create database game_database;

drop table users;
drop table characters;
drop table items;
drop table inventory;
drop table bosses;


create table if not exists users (
	id serial primary key,
	username varchar(20) not null,
	email varchar(30) unique,
	password_hash varchar(255) not null ,
	role varchar(10) not null default 'player' check( role in ('player', 'admin')),
	created_at timestamp default current_timestamp 
);

create table if not exists characters (
	id serial primary key,
	user_id int unique references users(id) on delete cascade,
	level int default 0 check (level >= 0),
	gold int default 0 check (gold >= 0),
	xp int default 0 check (xp >= 0),
	max_xp int default 100 check (max_xp  >= 0),
	hp int default 100 check (hp >= 0),
	max_hp int not null default 100 check (max_hp >= 0),
	attack int check (attack > 0),
	defense int check (defense > 0),
	constraint hp_check check (hp >= 0 and hp <= max_hp)
);

create table if not exists items (
	id serial primary key,
	name varchar(50) not null,
	type varchar(30) not null,
	stat_bonus int,
	rarity varchar(50) not null default 'common' check( rarity in ('legendary', 'mythic', 'epic', 'rare', 'common')),
	description varchar(100)
);

create table if not exists inventory (
	id serial primary key,
	user_id int references users(id) on delete cascade,
	item_id int references items(id) on delete cascade,
	is_equipped boolean default false
);

create table if not exists bosses (
	id serial primary key,
	name varchar(30) not null,
	hp int default 100,
	reward_gold int default 10,
	reward_xp int default 30
);

create table enemies (
	id serial primary key,
	name VARCHAR(50) NOT NULL,
    max_hp INTEGER NOT NULL CHECK (max_hp > 0),
    attack INTEGER NOT NULL CHECK (attack >= 0),
    defense INTEGER NOT NULL CHECK (defense >= 0),
    xp_reward INTEGER NOT NULL CHECK (xp_reward >= 0),
    gold_reward INTEGER NOT NULL CHECK (gold_reward >= 0),
    description TEXT
);

INSERT INTO enemies
(name, max_hp, attack, defense, xp_reward, gold_reward, description)
VALUES
('Лесной слизень', 30, 3, 0, 15, 5, 'Слабый противник из леса.'),
('Дикий волк', 60, 7, 2, 30, 12, 'Быстрый и опасный зверь.'),
('Скелет-воин', 100, 12, 5, 50, 25, 'Скелет, вооружённый старым мечом.');

alter table users add admin_password_hash Varchar(255);

CREATE TABLE IF NOT EXISTS password_resets (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL
);

CREATE EXTENSION IF NOT EXISTS pgcrypto;


INSERT INTO users (username, email, password_hash, role, admin_password_hash)
VALUES ('admin', 'admin@example.com', crypt('Admin12345', gen_salt('bf', 10)), 'admin', crypt('AdminPanel123', gen_salt('bf', 10)))
ON CONFLICT (email) DO NOTHING;

update users set admin_password_hash = crypt('AdminPanel123', gen_salt('bf', 10)) where role = 'admin';

