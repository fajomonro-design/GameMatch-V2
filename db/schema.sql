CREATE TABLE IF NOT EXISTS users (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), email text UNIQUE NOT NULL, username text NOT NULL, password_hash text NOT NULL,
 bio text NOT NULL DEFAULT '', age_group text NOT NULL DEFAULT '', languages text NOT NULL DEFAULT 'Français', style text NOT NULL DEFAULT 'Détente',
 availability text[] NOT NULL DEFAULT '{}', role text NOT NULL DEFAULT 'user' CHECK(role IN ('user','admin')), suspended boolean NOT NULL DEFAULT false,
 created_at timestamptz NOT NULL DEFAULT now());
CREATE UNIQUE INDEX IF NOT EXISTS users_username_lower ON users(lower(username));
CREATE TABLE IF NOT EXISTS sessions (token_hash text PRIMARY KEY, user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires_at timestamptz NOT NULL);
CREATE TABLE IF NOT EXISTS login_attempts (key text PRIMARY KEY, attempts integer NOT NULL DEFAULT 0, reset_at timestamptz NOT NULL);
CREATE TABLE IF NOT EXISTS games (id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY, name text UNIQUE NOT NULL, genre text NOT NULL DEFAULT '', emoji text NOT NULL DEFAULT '🎮');
CREATE TABLE IF NOT EXISTS user_games (user_id uuid REFERENCES users(id) ON DELETE CASCADE, game_id integer REFERENCES games(id) ON DELETE CASCADE, platform text NOT NULL, level integer NOT NULL CHECK(level BETWEEN 1 AND 5), PRIMARY KEY(user_id,game_id,platform));
CREATE TABLE IF NOT EXISTS friends (sender uuid REFERENCES users(id) ON DELETE CASCADE, receiver uuid REFERENCES users(id) ON DELETE CASCADE, status text NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','accepted')), created_at timestamptz DEFAULT now(), PRIMARY KEY(sender,receiver), CHECK(sender<>receiver));
CREATE UNIQUE INDEX IF NOT EXISTS friends_pair ON friends(least(sender,receiver),greatest(sender,receiver));
CREATE TABLE IF NOT EXISTS favorites (user_id uuid REFERENCES users(id) ON DELETE CASCADE, target_id uuid REFERENCES users(id) ON DELETE CASCADE, PRIMARY KEY(user_id,target_id),CHECK(user_id<>target_id));
CREATE TABLE IF NOT EXISTS blocks (user_id uuid REFERENCES users(id) ON DELETE CASCADE, target_id uuid REFERENCES users(id) ON DELETE CASCADE, PRIMARY KEY(user_id,target_id),CHECK(user_id<>target_id));
CREATE TABLE IF NOT EXISTS messages (id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, sender uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE, receiver uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE, body text NOT NULL CHECK(length(body) BETWEEN 1 AND 2000), created_at timestamptz NOT NULL DEFAULT now(), CHECK(sender<>receiver));
CREATE INDEX IF NOT EXISTS messages_pair ON messages(sender,receiver,created_at);
CREATE TABLE IF NOT EXISTS notifications (id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE, body text NOT NULL, read_at timestamptz, created_at timestamptz NOT NULL DEFAULT now());
CREATE TABLE IF NOT EXISTS reports (id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, reporter uuid REFERENCES users(id) ON DELETE SET NULL, target uuid REFERENCES users(id) ON DELETE SET NULL, reason text NOT NULL, detail text NOT NULL DEFAULT '', status text NOT NULL DEFAULT 'open' CHECK(status IN ('open','closed')), created_at timestamptz NOT NULL DEFAULT now());
CREATE TABLE IF NOT EXISTS teams (id uuid PRIMARY KEY DEFAULT gen_random_uuid(), owner uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE, name text NOT NULL, description text NOT NULL DEFAULT '', game_id integer REFERENCES games(id) ON DELETE SET NULL, created_at timestamptz NOT NULL DEFAULT now());
CREATE TABLE IF NOT EXISTS team_members (team_id uuid REFERENCES teams(id) ON DELETE CASCADE, user_id uuid REFERENCES users(id) ON DELETE CASCADE, PRIMARY KEY(team_id,user_id));
CREATE TABLE IF NOT EXISTS audit_logs (id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY, actor uuid REFERENCES users(id) ON DELETE SET NULL, action text NOT NULL, created_at timestamptz NOT NULL DEFAULT now());
CREATE INDEX IF NOT EXISTS notifications_user ON notifications(user_id,created_at DESC);
CREATE INDEX IF NOT EXISTS user_games_game ON user_games(game_id);
INSERT INTO games(name,genre,emoji) VALUES ('Valorant','FPS','🎯'),('Fortnite','Battle Royale','⚡'),('Minecraft','Sandbox','🧱'),('Rocket League','Sport','🚗'),('League of Legends','MOBA','⚔️'),('Apex Legends','Battle Royale','🔥'),('Counter-Strike 2','FPS','🎮'),('EA Sports FC','Sport','⚽'),('Overwatch 2','FPS','🛡️'),('Rainbow Six Siege','FPS','🎖️'),('GTA Online','Action','🌆'),('Call of Duty','FPS','🎮'),('Marvel Rivals','Action','✨'),('Roblox','Sandbox','🧩') ON CONFLICT(name) DO NOTHING;

-- V3 : sessions de jeu, migration non destructive.
CREATE TABLE IF NOT EXISTS game_sessions (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), owner uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
 game_id integer NOT NULL REFERENCES games(id) ON DELETE CASCADE, title text NOT NULL CHECK(length(title) BETWEEN 3 AND 80),
 description text NOT NULL DEFAULT '', platform text NOT NULL, starts_at timestamptz NOT NULL,
 capacity integer NOT NULL CHECK(capacity BETWEEN 2 AND 20), cancelled boolean NOT NULL DEFAULT false,
 created_at timestamptz NOT NULL DEFAULT now());
CREATE TABLE IF NOT EXISTS game_session_members (
 session_id uuid REFERENCES game_sessions(id) ON DELETE CASCADE,
 user_id uuid REFERENCES users(id) ON DELETE CASCADE, PRIMARY KEY(session_id,user_id));
CREATE INDEX IF NOT EXISTS game_sessions_start ON game_sessions(starts_at) WHERE NOT cancelled;
CREATE INDEX IF NOT EXISTS sessions_expiration ON sessions(expires_at);
CREATE INDEX IF NOT EXISTS session_members_user ON game_session_members(user_id);
CREATE INDEX IF NOT EXISTS friends_receiver ON friends(receiver,status);
ALTER TABLE users ADD COLUMN IF NOT EXISTS premium_until timestamptz;
CREATE TABLE IF NOT EXISTS recovery_codes (
 user_id uuid PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
 code_hash text NOT NULL UNIQUE, created_at timestamptz NOT NULL DEFAULT now());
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
