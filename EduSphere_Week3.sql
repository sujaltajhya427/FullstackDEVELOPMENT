-- EduSphere - Week 3 Workshop
-- Select your existing project database in phpMyAdmin before running.
-- Run once in an empty project database (or with these table names unused).

CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE courses (
    course_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    image_alt VARCHAR(200) NOT NULL,
    course_link VARCHAR(500) NOT NULL,
    course_level VARCHAR(30) NOT NULL,
    duration_weeks INT UNSIGNED NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
) ENGINE=InnoDB;

CREATE TABLE resources (
    resource_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    resource_url VARCHAR(500) NOT NULL,
    FOREIGN KEY (course_id) REFERENCES courses(course_id)
) ENGINE=InnoDB;

INSERT INTO categories (category_id, category_name) VALUES
(1, 'Programming'),
(2, 'Web development'),
(3, 'Computer science');

INSERT INTO courses (course_id, category_id, title, description, image_url, image_alt, course_link, course_level, duration_weeks) VALUES
(1, 1, 'Introduction to Python', 'Learn variables, conditions, loops and functions with simple examples.', 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=700&q=80', 'Code displayed on a computer screen', 'https://www.python.org/about/gettingstarted/', 'Beginner', 6),
(2, 2, 'HTML and CSS Basics', 'Understand webpage structure, styling, layouts and responsive design.', 'https://images.unsplash.com/photo-1547658719-da2b51169166?auto=format&fit=crop&w=700&q=80', 'Web development workspace with a laptop', 'https://developer.mozilla.org/en-US/docs/Learn_web_development', 'Beginner', 8),
(3, 3, 'Computer Fundamentals', 'Explore computer components, operating systems and basic networking.', 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=700&q=80', 'Computer hardware circuit board', 'https://www.geeksforgeeks.org/computer-science-fundamentals/', 'Intermediate', 5);

INSERT INTO resources (resource_id, course_id, title, description, resource_url) VALUES
(1, 1, 'Programming notes', 'Review basic programming concepts and examples.', 'https://www.w3schools.com/python/'),
(2, 2, 'Web development guide', 'Practise HTML elements, CSS properties and page layouts.', 'https://www.w3schools.com/html/'),
(3, 1, 'Problem-solving practice', 'Improve your logical thinking through coding exercises.', 'https://www.hackerrank.com/domains/python');

-- INNER JOIN: only courses with resources.
SELECT c.title AS course_title, r.title AS resource_title
FROM courses c
INNER JOIN resources r ON c.course_id = r.course_id;

-- LEFT JOIN: all courses, including those without resources.
SELECT c.title AS course_title, r.title AS resource_title
FROM courses c
LEFT JOIN resources r ON c.course_id = r.course_id;

-- Reusable view.
CREATE VIEW course_resources AS
SELECT c.title AS course_title, r.title AS resource_title, r.resource_url
FROM courses c
INNER JOIN resources r ON c.course_id = r.course_id;

SELECT * FROM course_resources;

-- Count resources for every course, including zero.
SELECT c.course_id, c.title, COUNT(r.resource_id) AS resource_count
FROM courses c
LEFT JOIN resources r ON c.course_id = r.course_id
GROUP BY c.course_id, c.title;

-- CTE: courses with more than one resource.
WITH ResourceCounts AS (
    SELECT c.course_id, c.title, COUNT(r.resource_id) AS resource_count
    FROM courses c
    LEFT JOIN resources r ON c.course_id = r.course_id
    GROUP BY c.course_id, c.title
)
SELECT course_id, title, resource_count
FROM ResourceCounts
WHERE resource_count > 1;
