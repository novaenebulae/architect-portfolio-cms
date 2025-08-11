<?php

namespace Controllers;

use Core\ApiResponse;
use Core\Controller;
use Core\FileUpload;
use Core\ImageProcessor;
use Core\Request;
use Core\Response;
use Exception;
use finfo;
use Models\Image;
use Models\Item;

class FileController extends Controller
{
    /**
     * Image model
     *
     * @var Image
     */
    protected $imageModel;

    /**
     * File upload service
     *
     * @var FileUpload
     */
    protected $fileUpload;

    /**
     * Image processor service
     *
     * @var ImageProcessor
     */
    protected $imageProcessor;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        $this->imageModel = new Image($this->db);
        $this->fileUpload = new FileUpload();
        $this->imageProcessor = new ImageProcessor($this->fileUpload);
    }

    /**
     * Allowed MIME types for serving files
     */
    protected $allowedMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',
        'application/pdf'
    ];

    /**
     * Serve uploaded files
     * GET /data/uploads/{path}
     *
     * @param Request $request Request object
     * @return Response
     */
    public function serveUploadedFile(Request $request)
    {
        $path = $request->getRouteParam('path');

        if (!$path) {
            error_log("FileController: Aucun paramètre de chemin trouvé");
            return new Response('Aucun chemin spécifié', 404);
        }

        // Assainir le chemin
        $path = $this->sanitizePath($path);

        // Construire le chemin complet du fichier
        $filePath = APP_ROOT . '/data/uploads/' . $path;

        // Vérifier que le fichier existe
        if (!file_exists($filePath) || !is_file($filePath)) {
            error_log("FileController: Fichier non trouvé: " . $filePath);
            return new Response('Fichier non trouvé', 404);
        }

        // Obtenir le type MIME
        $mimeType = $this->getMimeType($filePath);

        // Vérifier les types MIME autorisés
        if (!in_array($mimeType, $this->allowedMimeTypes)) {
            error_log("FileController: Type MIME non autorisé: " . $mimeType);
            return new Response('Type de fichier interdit', 403);
        }

        // Lire le contenu du fichier
        $content = file_get_contents($filePath);
        if ($content === false) {
            error_log("FileController: Échec de la lecture du fichier: " . $filePath);
            return new Response('Échec de la lecture du fichier', 500);
        }

        $fileSize = strlen($content);

        // Définir les en-têtes de réponse
        $headers = [
            'Content-Type' => $mimeType,
            'Content-Length' => $fileSize,
            'Cache-Control' => 'public, max-age=31536000',
            'Accept-Ranges' => 'bytes'
        ];

        return new Response($content, 200, $headers);
    }

    /**
     * Upload images to a project (Version améliorée avec limite augmentée)
     */
    public function upload(Request $request)
    {
        try {
            error_log("FileController::upload - Début");

            $projectId = $request->getRouteParam('id');
            if (!$projectId) {
                return ApiResponse::makeError('ID du projet requis', ['project' => 'ID du projet requis'], 400);
            }

            // Vérifications préliminaires...
            $projectModel = new Item($this->db);
            $project = $projectModel->getProject($projectId);
            if (!$project) {
                return ApiResponse::makeError('Projet non trouvé', ['project' => 'Projet non trouvé'], 404);
            }

            if (empty($_FILES['images'])) {
                return ApiResponse::makeError('Aucun fichier uploadé', ['files' => 'Aucun fichier uploadé'], 400);
            }

            $files = $this->restructureFiles($_FILES['images']);

            // Augmenter la limite à 30 images
            if (count($files) > 30) {
                return ApiResponse::makeError('Trop de fichiers', ['files' => 'Maximum 30 fichiers autorisés par upload'], 400);
            }

            $results = [];
            $success = true;
            $errors = [];
            $processedCount = 0;

            // Commencer la transaction
            $this->db->beginTransaction();

            try {
                foreach ($files as $index => $file) {
                    // Ignorer les fichiers avec des erreurs d'upload
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        error_log("Fichier ignoré à cause d'une erreur d'upload: " . $file['name'] . " (erreur: " . $file['error'] . ")");
                        continue;
                    }

                    $result = $this->processUploadedFile($file, $projectId);
                    $results[] = $result;

                    if ($result['success']) {
                        $processedCount++;
                    } else {
                        $success = false;
                        $errors[] = $result['message'] . ' (fichier: ' . $result['original_name'] . ')';
                    }
                }

                // Considérer l'opération comme réussie si au moins une image a été traitée
                if ($processedCount > 0) {
                    $this->safeCommit();
                    $message = $processedCount . ' fichier(s) uploadé(s) avec succès';
                    if (!empty($errors)) {
                        $message .= '. Quelques erreurs ont été ignorées.';
                    }
                    return ApiResponse::makeSuccess($results, $message);
                } else {
                    $this->safeRollback();
                    return ApiResponse::makeError('Aucun fichier n\'a pu être traité', $errors, 400);
                }

            } catch (Exception $e) {
                $this->safeRollback();
                throw $e;
            }

        } catch (Exception $e) {
            error_log("Erreur fatale dans FileController::upload: " . $e->getMessage());
            return ApiResponse::makeServerError('Erreur serveur: ' . $e->getMessage());
        }
    }

    /**
     * Delete an image
     *
     * DELETE /api/images/{id}
     *
     * @param Request $request Request object
     * @return ApiResponse
     */
    public function delete(Request $request)
    {
        try {
            // Extraire l'ID de l'image du paramètre de route
            $imageId = $request->getRouteParam('id');

            if (!$imageId) {
                return ApiResponse::makeError('ID de l\'image requis', ['image' => 'ID de l\'image requis'], 400);
            }

            // Obtenir l'enregistrement de l'image
            $image = $this->imageModel->getImageById($imageId);

            if (!$image) {
                return ApiResponse::makeError('Image non trouvée', ['image' => 'Image non trouvée'], 404);
            }

            // Supprimer les fichiers d'image
            $result = $this->fileUpload->deleteImage($image['project_id'], $image['filename']);

            if (!$result) {
                return ApiResponse::makeServerError('Échec de la suppression des fichiers d\'image');
            }

            // Supprimer l'enregistrement de l'image
            $result = $this->imageModel->deleteImageRecord($imageId);

            if (!$result) {
                return ApiResponse::makeServerError('Échec de la suppression de l\'enregistrement d\'image');
            }

            return ApiResponse::makeSuccess(null, 'Image supprimée avec succès');

        } catch (Exception $e) {
            error_log("Erreur dans FileController::delete: " . $e->getMessage());
            return ApiResponse::makeServerError('Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Set a featured image for a project
     *
     * POST /api/images/featured
     *
     * @param Request $request Request object
     * @return ApiResponse
     */
    public function setFeatured(Request $request)
    {
        try {
            error_log("FileController::setFeatured appelé");

            // Obtenir l'ID du projet et l'ID de l'image de la requête
            $data = $this->getRequestData();
            error_log("Données de la requête: " . json_encode($data));

            if (!isset($data['project_id']) || !isset($data['image_id'])) {
                error_log("Champs requis manquants dans les données de la requête");
                return ApiResponse::makeError('Requête invalide', [
                    'project_id' => 'ID du projet requis',
                    'image_id' => 'ID de l\'image requis'
                ], 400);
            }

            $projectId = $data['project_id'];
            $imageId = $data['image_id'];
            error_log("Définition de l'image {$imageId} comme mise en avant pour le projet {$projectId}");

            // Vérifier que le projet existe
            $projectModel = new Item($this->db);
            $project = $projectModel->getProject($projectId);

            if (!$project) {
                error_log("Projet {$projectId} non trouvé");
                return ApiResponse::makeError('Projet non trouvé', ['project' => 'Projet non trouvé'], 404);
            }

            // Vérifier que l'image existe et appartient au projet
            $sql = "SELECT * FROM image WHERE id = ? AND project_id = ?";
            $image = $this->db->fetch($sql, [$imageId, $projectId]);

            if (!$image) {
                error_log("Image {$imageId} non trouvée ou n'appartient pas au projet {$projectId}");
                return ApiResponse::makeError('Image non trouvée ou n\'appartient pas au projet', ['image' => 'Image non trouvée ou n\'appartient pas au projet'], 404);
            }

            error_log("Image trouvée: " . json_encode($image));

            // Définir comme mise en avant (utiliser la transaction interne)
            $result = $this->imageModel->setFeaturedImage($projectId, $imageId, true);

            if (!$result) {
                error_log("Échec de la définition de l'image {$imageId} comme mise en avant pour le projet {$projectId}");
                return ApiResponse::makeServerError('Échec de la définition de l\'image mise en avant');
            }

            error_log("Image {$imageId} définie avec succès comme mise en avant pour le projet {$projectId}");
            return ApiResponse::makeSuccess(null, 'Image mise en avant définie avec succès');

        } catch (Exception $e) {
            error_log("Exception lors de la définition de l'image mise en avant: " . $e->getMessage());
            return ApiResponse::makeServerError('Erreur lors de la définition de l\'image mise en avant: ' . $e->getMessage());
        }
    }

    /**
     * Restructure files array for processing
     *
     * @param array $files Files array from $_FILES
     * @return array Restructured files array
     */
    protected function restructureFiles($files)
    {
        $result = [];

        if (isset($files['name']) && is_array($files['name'])) {
            for ($i = 0; $i < count($files['name']); $i++) {
                // Ne traiter que les fichiers valides (sans erreur UPLOAD_ERR_NO_FILE)
                if (!empty($files['name'][$i]) && $files['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                    $result[] = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i],
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * Process an uploaded file
     *
     * @param array $file File data
     * @param int $projectId Project ID
     * @return array Processing result
     */
    protected function processUploadedFile($file, $projectId)
    {
        $result = [
            'original_name' => $file['name'],
            'success' => false,
            'message' => '',
            'image_id' => null,
            'urls' => []
        ];

        try {
            error_log("Début du traitement du fichier: " . $file['name']);

            // Valider le fichier avant l'upload
            if (!$this->fileUpload->validateImageFile($file)) {
                $result['message'] = 'Fichier invalide ou type non supporté';
                error_log("Validation échouée pour: " . $file['name']);
                return $result;
            }

            error_log("Fichier validé: " . $file['name']);

            // Uploader le fichier
            $uploadResult = $this->fileUpload->upload($file, $projectId);

            if (!$uploadResult) {
                $result['message'] = 'Échec de l\'upload du fichier';
                error_log("Upload échoué pour: " . $file['name']);
                return $result;
            }

            error_log("Fichier uploadé avec succès: " . $uploadResult['filename']);

            // Traiter l'image (générer les différentes tailles)
            $imagePath = $uploadResult['path'];
            $filename = $uploadResult['filename'];

            $processResult = $this->imageProcessor->generateSizes($imagePath, $projectId, $filename);

            if (!$processResult) {
                // Nettoyer le fichier original en cas d'échec du traitement
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
                $result['message'] = 'Échec du traitement de l\'image';
                error_log("Traitement de l'image échoué pour: " . $filename);
                return $result;
            }

            error_log("Image traitée avec succès: " . $filename);

            // Sauvegarder en base de données
            $imageId = $this->imageModel->saveImageRecord(
                $projectId,
                $filename,
                $file['name'],
                null,  // sort_order (utilisera la valeur par défaut)
                false  // is_featured (par défaut false, sera défini plus tard si nécessaire)
            );

            if (!$imageId) {
                // Nettoyer les fichiers en cas d'échec de la sauvegarde
                $this->fileUpload->deleteImage($projectId, $filename);
                $result['message'] = 'Échec de la sauvegarde de l\'enregistrement d\'image';
                error_log("Sauvegarde DB échouée pour: " . $filename);
                return $result;
            }

            error_log("Enregistrement DB créé avec succès, ID: " . $imageId);

            // Définir comme image mise en avant si c'est la première image
            $imageCount = $this->imageModel->getImageCount($projectId);
            if ($imageCount === 1) {
                // Ne pas utiliser de transaction interne car nous sommes déjà dans une transaction
                $featuredResult = $this->imageModel->setFeaturedImage($projectId, $imageId, false);
                if ($featuredResult) {
                    error_log("Image définie comme mise en avant (première image du projet)");
                } else {
                    error_log("Échec de la définition de l'image comme mise en avant");
                }
            }

            // Construire les URLs
            $urls = [
                'original' => $this->imageModel->getImageUrl($filename, $projectId . '/original'),
                'medium' => $this->imageModel->getImageUrl($filename, $projectId . '/medium'),
                'thumb' => $this->imageModel->getImageUrl($filename, $projectId . '/thumb')
            ];

            $result['success'] = true;
            $result['message'] = 'Fichier uploadé avec succès';
            $result['image_id'] = $imageId;
            $result['urls'] = $urls;

            error_log("Traitement terminé avec succès pour: " . $file['name']);
            return $result;
        } catch (Exception $e) {
            error_log("Erreur lors du traitement du fichier " . $file['name'] . ": " . $e->getMessage());
            $result['message'] = 'Erreur: ' . $e->getMessage();
            return $result;
        }
    }

    /**
     * Sanitize file path
     *
     * @param string $path Path to sanitize
     * @return string Sanitized path
     */
    protected function sanitizePath($path)
    {
        // Supprimer les caractères dangereux
        $path = str_replace(['../', '..\\'], '', $path);

        // Supprimer les caractères nuls
        $path = str_replace("\0", '', $path);

        // Normaliser les séparateurs de répertoire
        $path = str_replace('\\', '/', $path);

        return $path;
    }

    /**
     * Get MIME type of a file
     *
     * @param string $filePath File path
     * @return string MIME type
     */
    protected function getMimeType($filePath)
    {
        if (function_exists('mime_content_type')) {
            return mime_content_type($filePath);
        }

        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            return $finfo->file($filePath);
        }

        // Fallback based on file extension
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf'
        ];

        return $mimeTypes[$extension] ?? 'application/octet-stream';
    }

    /**
     * Get request data (JSON or form data)
     *
     * @return array Request data
     */
    protected function getRequestData()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (strpos($contentType, 'application/json') !== false) {
            $input = file_get_contents('php://input');
            return json_decode($input, true) ?: [];
        }

        return $_POST;
    }

    /**
     * Safely commit transaction
     *
     * @return void
     */
    protected function safeCommit()
    {
        try {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->commit();
            }
        } catch (Exception $e) {
            error_log("Erreur lors du commit: " . $e->getMessage());
        }
    }

    /**
     * Safely rollback transaction
     *
     * @return void
     */
    protected function safeRollback()
    {
        try {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollback();
            }
        } catch (Exception $e) {
            error_log("Erreur lors du rollback: " . $e->getMessage());
        }
    }
}