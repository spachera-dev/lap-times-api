CREATE DATABASE lap_times CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lap_times;

CREATE TABLE drivers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  country CHAR(2)
);

CREATE TABLE tracks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  country CHAR(2),
  length_km DECIMAL(5,3)
);

CREATE TABLE cars (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  class VARCHAR(50)
);

CREATE TABLE lap_times (
  id INT AUTO_INCREMENT PRIMARY KEY,
  driver_id INT NOT NULL,
  track_id INT NOT NULL,
  car_id INT NOT NULL,
  time_ms INT NOT NULL,
  set_on DATE NOT NULL,
  FOREIGN KEY (driver_id) REFERENCES drivers(id),
  FOREIGN KEY (track_id) REFERENCES tracks(id),
  FOREIGN KEY (car_id) REFERENCES cars(id)
);