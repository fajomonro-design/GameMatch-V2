BEGIN;
CREATE TABLE IF NOT EXISTS gm_avatars (
 user_id uuid PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 mime text NOT NULL CHECK(mime IN ('image/png','image/jpeg','image/webp')),
 data text NOT NULL CHECK(length(data)<=349528)
);
CREATE TABLE IF NOT EXISTS gm_game_images (
 game_id integer PRIMARY KEY REFERENCES games(id) ON DELETE CASCADE,
 mime text NOT NULL CHECK(mime IN ('image/png','image/jpeg','image/webp')),
 data text NOT NULL CHECK(length(data)<=349528)
);
CREATE INDEX IF NOT EXISTS gm_users_created ON users(created_at);
COMMIT;
