PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    login TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    birthday TEXT NOT NULL,
    name TEXT NOT NULL,
    surname TEXT NOT NULL,
    city TEXT NOT NULL,
    patronymic TEXT NOT NULL,
    role TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS tutors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    subject TEXT NOT NULL,
    experience INTEGER NOT NULL,
    price INTEGER NOT NULL,
    duration INTEGER NOT NULL,
    education TEXT NOT NULL,
    about TEXT NOT NULL,
    phone TEXT NOT NULL,
    location TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
