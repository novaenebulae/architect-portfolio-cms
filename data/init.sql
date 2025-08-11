-- Initialize database for CMS Portfolio

-- Create user table
CREATE TABLE IF NOT EXISTS user
(
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT UNIQUE NOT NULL,
    role          TEXT     DEFAULT 'admin',
    token         TEXT,
    token_expires DATETIME,
    metadata      TEXT, -- JSON field for storing cabinet information
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Create item table
CREATE TABLE IF NOT EXISTS item
(
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    itemtype       TEXT NOT NULL,
    header         TEXT,
    title          TEXT NOT NULL,
    subtitle       TEXT,
    footer         TEXT,
    coverimagepath TEXT,
    content        TEXT,
    metadata       TEXT, -- JSON for flexible data
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Create layout table
CREATE TABLE IF NOT EXISTS layout
(
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    parentitemid INTEGER  DEFAULT 0,
    sortorder    INTEGER  DEFAULT 0,
    itemtype     TEXT NOT NULL,
    itemid       INTEGER,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS image
(
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id    INTEGER NOT NULL,
    filename      TEXT    NOT NULL,
    original_name TEXT    NOT NULL,
    sort_order    INTEGER  DEFAULT 0,
    is_featured   INTEGER  DEFAULT 0, -- SQLite uses INTEGER for boolean (0 = false, 1 = true)
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES item (id) ON DELETE CASCADE
);

-- Create indexes for performance
CREATE INDEX IF NOT EXISTS idx_image_project_id ON image (project_id);
CREATE INDEX IF NOT EXISTS idx_image_is_featured ON image (is_featured);
CREATE INDEX IF NOT EXISTS idx_image_sort_order ON image (sort_order);

-- Create indexes for performance
CREATE INDEX IF NOT EXISTS idx_item_itemtype ON item (itemtype);
CREATE INDEX IF NOT EXISTS idx_layout_parentitemid ON layout (parentitemid);
CREATE INDEX IF NOT EXISTS idx_layout_itemtype ON layout (itemtype);
CREATE INDEX IF NOT EXISTS idx_layout_itemid ON layout (itemid);

-- Insert default admin user
INSERT INTO user (email, role)
VALUES ('admin@example.com', 'admin');

-- Insert test data
INSERT INTO item (itemtype, title, subtitle, content)
VALUES ('project', 'Sample Project', 'A test project', 'This is a sample project content.');

INSERT INTO layout (parentitemid, sortorder, itemtype, itemid)
VALUES (0, 1, 'project', 1);