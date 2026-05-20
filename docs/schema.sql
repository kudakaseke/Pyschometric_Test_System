-- SQL Server schema reference for Flask MVP

CREATE TABLE users (
  user_id INT IDENTITY(1,1) PRIMARY KEY,
  full_name NVARCHAR(120) NOT NULL,
  email NVARCHAR(180) NOT NULL UNIQUE,
  password_hash NVARCHAR(MAX) NOT NULL,
  role NVARCHAR(20) NOT NULL DEFAULT 'candidate',
  is_authorised BIT NOT NULL DEFAULT 1,
  created_at DATETIME2 NOT NULL DEFAULT SYSUTCDATETIME()
);

CREATE TABLE tests (
  test_id INT IDENTITY(1,1) PRIMARY KEY,
  test_name NVARCHAR(160) NOT NULL,
  description NVARCHAR(MAX),
  duration_minutes INT NOT NULL,
  auto_scored BIT NOT NULL DEFAULT 1,
  created_at DATETIME2 NOT NULL DEFAULT SYSUTCDATETIME()
);

CREATE TABLE questions (
  question_id INT IDENTITY(1,1) PRIMARY KEY,
  test_id INT NOT NULL REFERENCES tests(test_id) ON DELETE CASCADE,
  question_text NVARCHAR(MAX) NOT NULL,
  option_a NVARCHAR(MAX) NOT NULL,
  option_b NVARCHAR(MAX) NOT NULL,
  option_c NVARCHAR(MAX) NOT NULL,
  option_d NVARCHAR(MAX) NOT NULL,
  correct_answer NCHAR(1),
  question_order INT NOT NULL
);

CREATE TABLE test_attempts (
  attempt_id INT IDENTITY(1,1) PRIMARY KEY,
  user_id INT NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
  test_id INT NOT NULL REFERENCES tests(test_id) ON DELETE CASCADE,
  score_json NVARCHAR(MAX),
  status NVARCHAR(20) NOT NULL,
  started_at DATETIME2 NOT NULL,
  submitted_at DATETIME2,
  expires_at DATETIME2 NOT NULL
);

CREATE TABLE responses (
  response_id INT IDENTITY(1,1) PRIMARY KEY,
  attempt_id INT NOT NULL REFERENCES test_attempts(attempt_id) ON DELETE CASCADE,
  question_id INT NOT NULL REFERENCES questions(question_id) ON DELETE CASCADE,
  selected_answer NCHAR(1) NOT NULL,
  created_at DATETIME2 NOT NULL DEFAULT SYSUTCDATETIME(),
  updated_at DATETIME2,
  CONSTRAINT UQ_responses_attempt_question UNIQUE (attempt_id, question_id)
);
