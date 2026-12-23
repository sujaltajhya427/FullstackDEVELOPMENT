<?php
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$levels = ['Beginner', 'Intermediate', 'Advanced'];
$search = trim((string) ($_GET['q'] ?? ''));
$filter = trim((string) ($_GET['filter'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'c.title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'c.course_level = :filter';
    $params['filter'] = $filter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM courses c INNER JOIN categories cat ON c.category_id = cat.category_id';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalPages = max(1, (int) ceil((int) $count->fetchColumn() / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare('SELECT c.*, cat.category_name' . $fromSql . $whereSql
    . ' ORDER BY c.course_id DESC LIMIT :limit OFFSET :offset');
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$courses = $stmt->fetchAll();

// The other sections use every course, not only the current page
$allCourses = $pdo->query('SELECT c.*, cat.category_name' . $fromSql . ' ORDER BY c.course_id DESC')->fetchAll();

// Filter Beginner courses using DB data
$beginnerCourses = array_filter(
    $allCourses,
    fn($course) => $course['course_level'] === 'Beginner'
);

// Build summaries & total weeks
$courseSummaries = array_map(
    fn($course) => $course['title'] . ' (' . formatDuration((int) $course['duration_weeks']) . ')',
    $allCourses
);

$totalWeeks = array_reduce(
    $allCourses,
    fn($total, $course) => $total + (int) $course['duration_weeks'],
    0
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSphere | Student Learning Hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header" id="home">
        <div class="container header-content">
            <a class="logo" href="#home">Edu<span>Sphere</span></a>
            <nav aria-label="Main navigation">
                <ul class="nav-links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#courses">Courses</a></li>
                    <li><a href="#beginner-courses">Beginner Courses</a></li>
                    <li><a href="#course-glance">Course at a glance</a></li>
                    <li><a href="#resources">Resources</a></li>
                    <li><a href="#media">Media</a></li>
                    <li><a href="add.php">+ Add Course</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <div class="hero-text">
                <p class="eyebrow">YOUR LEARNING JOURNEY STARTS HERE</p>
                <h1>Learn something new. <span>Every day.</span></h1>
                <p>Explore useful study materials, programming resources and learning content made for students.</p>
                <a class="primary-button" href="#courses">Explore courses</a>
            </div>
            <figure class="hero-image">
                <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1000&q=85" alt="Student working on a laptop at a desk">
                <figcaption>Make learning part of your everyday routine.</figcaption>
            </figure>
        </section>

        <div class="page-layout">
            <div class="main-content">
                <section id="courses" class="content-section">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow">START LEARNING</p>
                            <h2>Popular courses</h2>
                        </div>
                        <a href="add.php" class="primary-button">+ Add Course</a>
                    </div>
                    <form method="get" action="index.php" class="search-form">
                        <input type="search" name="q" placeholder="Search by title" aria-label="Search by title" value="<?= htmlspecialchars($search) ?>">
                        <select name="filter" aria-label="Level">
                            <option value="">All levels</option>
                            <?php foreach ($levels as $level): ?>
                                <option value="<?= $level ?>" <?= $filter === $level ? 'selected' : '' ?>><?= $level ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="primary-button">Search</button>
                        <a href="index.php">Reset</a>
                    </form>
                    <div class="course-grid">
                        <?php if (!$courses): ?>
                            <p>No records found.</p>
                        <?php endif; ?>
                        <?php foreach ($courses as $course): ?>
                            <article class="course-card">
                                <?php if (imageSrc($course) !== ''): ?>
                                    <img src="<?= htmlspecialchars(imageSrc($course)) ?>" alt="<?= htmlspecialchars($course['image_alt']) ?>">
                                <?php endif; ?>
                                <div class="card-body">
                                    <span class="tag"><?= htmlspecialchars($course['category_name']) ?></span>
                                    <h3><?= htmlspecialchars($course['title']) ?></h3>
                                    <p><?= htmlspecialchars($course['description']) ?></p>
                                    <p class="course-details">
                                        <?= htmlspecialchars($course['course_level']) ?> · <?= htmlspecialchars(formatDuration((int) $course['duration_weeks'])) ?>
                                    </p>
                                    <a href="<?= htmlspecialchars($course['course_link']) ?>" target="_blank" rel="noopener">Start learning ↗</a>
                                    <div style="margin-top: 10px; display: flex; gap: 12px;">
                                        <a href="edit.php?id=<?= (int) $course['course_id'] ?>">Edit</a>
                                        <a href="delete.php?id=<?= (int) $course['course_id'] ?>" style="color: #dc2626;">Delete</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <nav class="pagination" aria-label="Pages">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php $query = array_filter(['q' => $search, 'filter' => $filter, 'page' => $i], fn($v) => $v !== ''); ?>
                            <a href="<?= htmlspecialchars('index.php?' . http_build_query($query)) ?>#courses" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>
                    </nav>
                </section>

                <section id="beginner-courses" class="content-section">
                    <p class="eyebrow">START WITH THE BASICS</p>
                    <h2>Beginner Courses</h2>
                    <div class="course-grid">
                        <?php if (!$beginnerCourses): ?>
                            <p>No beginner courses found.</p>
                        <?php endif; ?>
                        <?php foreach ($beginnerCourses as $course): ?>
                            <article class="course-card">
                                <?php if (imageSrc($course) !== ''): ?>
                                    <img src="<?= htmlspecialchars(imageSrc($course)) ?>" alt="<?= htmlspecialchars($course['image_alt']) ?>">
                                <?php endif; ?>
                                <div class="card-body">
                                    <span class="tag"><?= htmlspecialchars($course['category_name']) ?></span>
                                    <h3><?= htmlspecialchars($course['title']) ?></h3>
                                    <p><?= htmlspecialchars($course['description']) ?></p>
                                    <p class="course-details">
                                        <?= htmlspecialchars($course['course_level']) ?> · <?= htmlspecialchars(formatDuration((int) $course['duration_weeks'])) ?>
                                    </p>
                                    <a href="<?= htmlspecialchars($course['course_link']) ?>" target="_blank" rel="noopener">Start learning ↗</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section id="course-glance" class="content-section">
                    <p class="eyebrow">YOUR STUDY PLAN</p>
                    <h2>Course at a glance</h2>
                    <?php if (!$courseSummaries): ?>
                        <p>No records found.</p>
                    <?php else: ?>
                        <ul class="course-summary-list">
                            <?php foreach ($courseSummaries as $summary): ?>
                                <li><?= htmlspecialchars($summary) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="study-total">Total study time: <?= $totalWeeks ?> weeks</p>
                    <?php endif; ?>
                </section>

                <section id="resources" class="content-section">
                    <p class="eyebrow">USEFUL MATERIALS</p>
                    <h2>Study resources</h2>
                    <div class="resource-list">
                        <article class="resource-item">
                            <div class="resource-icon" aria-hidden="true">📘</div>
                            <div>
                                <h3>Programming notes</h3>
                                <p>Review basic programming concepts and examples.</p>
                                <a href="https://www.w3schools.com/python/" target="_blank" rel="noopener">Read Python tutorials ↗</a>
                            </div>
                        </article>
                        <article class="resource-item">
                            <div class="resource-icon" aria-hidden="true">💻</div>
                            <div>
                                <h3>Web development guide</h3>
                                <p>Practise HTML elements, CSS properties and page layouts.</p>
                                <a href="https://www.w3schools.com/html/" target="_blank" rel="noopener">Read HTML tutorials ↗</a>
                            </div>
                        </article>
                        <article class="resource-item">
                            <div class="resource-icon" aria-hidden="true">🧠</div>
                            <div>
                                <h3>Problem-solving practice</h3>
                                <p>Improve your logical thinking through coding exercises.</p>
                                <a href="https://www.hackerrank.com/domains/python" target="_blank" rel="noopener">Practise coding ↗</a>
                            </div>
                        </article>
                    </div>
                </section>

                <section id="media" class="content-section">
                    <p class="eyebrow">LEARN IN DIFFERENT WAYS</p>
                    <h2>Multimedia learning</h2>
                    <div class="media-grid">
                        <article class="media-card">
                            <h3>Learning video</h3>
                            <p>Watch this sample video using the built-in video controls.</p>
                            <video controls preload="metadata" poster="https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80">
                                <source src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4" type="video/mp4">
                                Your browser does not support the video element.
                            </video>
                            <p class="media-note">Sample HTML5 video demonstrating video playback.</p>
                        </article>
                        <article class="media-card">
                            <h3>Audio learning</h3>
                            <p>Use the audio player to listen to a sample audio clip.</p>
                            <div class="audio-icon" aria-hidden="true">🎧</div>
                            <audio controls preload="metadata">
                                <source src="https://www.w3schools.com/html/horse.ogg" type="audio/ogg">
                                <source src="https://www.w3schools.com/html/horse.mp3" type="audio/mpeg">
                                Your browser does not support the audio element.
                            </audio>
                            <p class="media-note">Sample audio demonstrating the HTML5 audio element.</p>
                        </article>
                    </div>
                </section>
            </div>

            <aside class="sidebar">
                <section class="side-card">
                    <p class="eyebrow">STUDENT CORNER</p>
                    <h2>Study tips</h2>
                    <ul class="tips-list">
                        <li>Make a simple weekly study plan.</li>
                        <li>Take short breaks while studying.</li>
                        <li>Practise coding regularly.</li>
                        <li>Revise your notes every week.</li>
                    </ul>
                </section>
                <section class="side-card announcement">
                    <p class="eyebrow">NOTICE BOARD</p>
                    <h2>Latest update</h2>
                    <p><strong>Workshop reminder</strong></p>
                    <p>Remember to complete your weekly practical tasks and keep your work organised.</p>
                </section>
                <section class="side-card">
                    <p class="eyebrow">QUICK LINKS</p>
                    <h2>Useful websites</h2>
                    <ul class="quick-links">
                        <li><a href="https://www.w3schools.com/" target="_blank" rel="noopener">W3Schools</a></li>
                        <li><a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN Web Docs</a></li>
                        <li><a href="https://github.com/" target="_blank" rel="noopener">GitHub</a></li>
                    </ul>
                </section>
            </aside>
        </div>
    </main>

    <footer id="contact" class="site-footer">
        <div class="container footer-content">
            <div>
                <a class="logo footer-logo" href="#home">Edu<span>Sphere</span></a>
                <p>A simple place to discover, learn and grow.</p>
            </div>
            <div>
                <h2>Contact</h2>
                <p>Email: edusphere@example.com</p>
                <p>Contact.no: 061-348567, +977 9812345678</p>
                <p>Student Learning Resource Platform</p>
            </div>
        </div>
        <p class="copyright">© 2026 EduSphere. Sujal Tajhya.</p>
    </footer>
</body>
</html>