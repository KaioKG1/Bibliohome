<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Leitor';

// Garante a tabela de conquistas permanentes caso ainda não exista
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_achievements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        achievement_key VARCHAR(50) NOT NULL,
        unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_ach (user_id, achievement_key),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
} catch (PDOException $e) {
    // Mantém o fluxo se já existir ou houver restrição de permissão
}

// Atualização de status via AJAX
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $book_id = (int) ($_POST['book_id'] ?? 0);
    $new_status = $_POST['status'] ?? 'Quero Ler';
    $allowed_statuses = ['Quero Ler', 'Lendo', 'Lido'];

    if ($book_id > 0 && in_array($new_status, $allowed_statuses, true)) {
        $stmt = $pdo->prepare("UPDATE books SET status = :status WHERE id = :id AND user_id = :user_id");
        $stmt->execute([
            'status'  => $new_status,
            'id'      => $book_id,
            'user_id' => $user_id,
        ]);
    }
    exit;
}

// Cadastro de novo livro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $year = (int) ($_POST['year'] ?? 0);
    $status = $_POST['status'] ?? 'Quero Ler';
    $allowed_statuses = ['Quero Ler', 'Lendo', 'Lido'];

    if (!in_array($status, $allowed_statuses, true)) {
        $status = 'Quero Ler';
    }

    if ($title !== '' && $author !== '' && $year > 0) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO books (user_id, title, author, year, status) VALUES (:user_id, :title, :author, :year, :status)"
            );
            $stmt->execute([
                'user_id' => $user_id,
                'title'   => $title,
                'author'  => $author,
                'year'    => $year,
                'status'  => $status,
            ]);
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            die("Erro ao salvar no banco de dados: " . $e->getMessage());
        }
    }
}

// Busca livros do usuário
$stmt = $pdo->prepare("SELECT * FROM books WHERE user_id = :user_id ORDER BY id DESC");
$stmt->execute(['user_id' => $user_id]);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estatísticas
$total_books = count($books);
$total_read = count(array_filter($books, fn($b) => $b['status'] === 'Lido'));
$total_reading = count(array_filter($books, fn($b) => $b['status'] === 'Lendo'));
$total_want = count(array_filter($books, fn($b) => $b['status'] === 'Quero Ler'));

// Configuração de conquistas
$achievements_config = [
    "first_book"    => ["title" => "Que comece a leitura!", "desc" => "Adicione seu primeiro livro à lista.", "current" => $total_books, "target" => 1],
    "first_reading" => ["title" => "Dando os primeiros passos", "desc" => "Altere o status de um livro para Lendo pela primeira vez.", "current" => $total_reading, "target" => 1],
    "first_read"    => ["title" => "Missão cumprida!", "desc" => "Marque seu primeiro livro como Lido.", "current" => $total_read, "target" => 1],
    "read_5"        => ["title" => "Leitor dedicado", "desc" => "Tenha pelo menos 5 livros com o status Lido.", "current" => $total_read, "target" => 5],
    "read_20"       => ["title" => "Leitor culto", "desc" => "Tenha pelo menos 20 livros com o status Lido.", "current" => $total_read, "target" => 20],
    "books_50"      => ["title" => "Uma biblioteca particular", "desc" => "Tenha pelo menos 50 livros adicionados à sua lista.", "current" => $total_books, "target" => 50],
    "want_10"       => ["title" => "O futuro me aguarda", "desc" => "Adicione pelo menos 10 livros com o status Quero Ler.", "current" => $total_want, "target" => 10],
    "reading_5"     => ["title" => "Leitura em andamento!", "desc" => "Tenha pelo menos 5 livros com o status Lendo.", "current" => $total_reading, "target" => 5],
    "books_100"     => ["title" => "Colecionador de histórias", "desc" => "Tenha pelo menos 100 livros adicionados à sua lista.", "current" => $total_books, "target" => 100],
    "read_50"       => ["title" => "Mestre das páginas", "desc" => "Tenha pelo menos 50 livros com o status Lido.", "current" => $total_read, "target" => 50],
];

// Grava conquistas atingidas permanentemente
foreach ($achievements_config as $key => $ach) {
    if ($ach['current'] >= $ach['target']) {
        $checkStmt = $pdo->prepare("SELECT id FROM user_achievements WHERE user_id = :user_id AND achievement_key = :key");
        $checkStmt->execute(['user_id' => $user_id, 'key' => $key]);
        if (!$checkStmt->fetch()) {
            $insertStmt = $pdo->prepare("INSERT INTO user_achievements (user_id, achievement_key) VALUES (:user_id, :key)");
            $insertStmt->execute(['user_id' => $user_id, 'key' => $key]);
        }
    }
}

// Busca conquistas desbloqueadas
$unlockedStmt = $pdo->prepare("SELECT achievement_key FROM user_achievements WHERE user_id = :user_id");
$unlockedStmt->execute(['user_id' => $user_id]);
$unlocked_keys = $unlockedStmt->fetchAll(PDO::FETCH_COLUMN);
$unlockedCount = count($unlocked_keys);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioHome - Biblioteca de <?php echo htmlspecialchars($username); ?></title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <span class="icon">📚</span>
                <div>
                    <h1>Biblioteca (<?php echo htmlspecialchars($username); ?>)</h1>
                    <p>Seus acervos em um só lugar</p>
                </div>
            </div>
            <div class="header-actions">
                <button id="btn-open-achievements" class="btn-achievements" data-unlocked-count="<?php echo $unlockedCount; ?>">
                    🏆 Conquistas
                    <span id="notification-badge" class="notification-badge" style="display: none;">0</span>
                </button>
                <button id="btn-open-modal" class="btn-primary">+ Adicionar Livro</button>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </div>
    </header>

    <main class="container">
        <section class="dashboard">
            <div class="card card-white">
                <p class="card-title">Livros cadastrados</p>
                <h2 id="total-books"><?php echo $total_books; ?></h2>
                <p class="card-subtitle">em seu acervo</p>
            </div>
            <div class="card card-dark">
                <p class="card-title">Livros lidos</p>
                <h2 id="total-read"><?php echo $total_read; ?></h2>
                <p class="card-subtitle">lidos do acervo</p>
            </div>
        </section>

        <section class="controls">
            <label for="search">Buscar por título ou autor</label>
            <div class="search-bar">
                <span class="search-icon">🔍</span>
                <input type="text" id="search" placeholder="Ex: Torto Arado ou Itamar Vieira">
            </div>
            <div class="filters">
                <button class="filter-btn active" data-filter="Todos">Todos</button>
                <button class="filter-btn" data-filter="Lendo">Lendo</button>
                <button class="filter-btn" data-filter="Quero Ler">Quero Ler</button>
                <button class="filter-btn" data-filter="Lido">Lidos</button>
            </div>
        </section>

        <section class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>LIVRO</th>
                        <th>AUTOR</th>
                        <th>ANO</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody id="book-list">
                    <?php if (empty($books)): ?>
                        <tr>
                            <td colspan="4" class="empty-row">Nenhum livro cadastrado ainda. Clique em "+ Adicionar Livro".</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($books as $book): ?>
                            <?php
                                $statusClass = '';
                                if ($book['status'] === 'Lido') $statusClass = 'status-lido';
                                elseif ($book['status'] === 'Lendo') $statusClass = 'status-lendo';
                                elseif ($book['status'] === 'Quero Ler') $statusClass = 'status-quero-ler';
                            ?>
                            <tr data-title="<?php echo strtolower(htmlspecialchars($book['title'])); ?>"
                                data-author="<?php echo strtolower(htmlspecialchars($book['author'])); ?>"
                                data-status="<?php echo htmlspecialchars($book['status']); ?>">
                                <td><strong><?php echo htmlspecialchars($book['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                <td><?php echo htmlspecialchars($book['year']); ?></td>
                                <td>
                                    <select class="status-select <?php echo $statusClass; ?>" onchange="updateBookStatus(<?php echo (int) $book['id']; ?>, this)">
                                        <option value="Quero Ler" <?php echo $book['status'] === 'Quero Ler' ? 'selected' : ''; ?>>Quero Ler</option>
                                        <option value="Lendo" <?php echo $book['status'] === 'Lendo' ? 'selected' : ''; ?>>Lendo</option>
                                        <option value="Lido" <?php echo $book['status'] === 'Lido' ? 'selected' : ''; ?>>Lido</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <!-- Modal de Conquistas -->
    <div id="achievements-modal" class="modal">
        <div class="achievements-modal-content">
            <div class="modal-header">
                <h2>🏆 Suas Conquistas</h2>
                <button id="btn-close-achievements" class="close-btn" type="button">&times;</button>
            </div>
            <p class="modal-subtitle">Acompanhe suas conquistas permanentes na plataforma:</p>

            <div class="achievements-scroll-area">
                <?php foreach ($achievements_config as $key => $ach): ?>
                    <?php
                        $curr = min($ach['current'], $ach['target']);
                        $target = $ach['target'];
                        $isCompleted = in_array($key, $unlocked_keys, true);
                        $perc = $isCompleted ? 100 : (($target > 0) ? round(($curr / $target) * 100) : 0);
                        $displayCurr = $isCompleted ? $target : $curr;
                    ?>
                    <div class="achievement-card <?php echo $isCompleted ? 'unlocked-card' : ''; ?>">
                        <div class="achievement-header">
                            <span class="achievement-title"><?php echo htmlspecialchars($ach['title']); ?></span>
                            <span class="achievement-counter <?php echo $isCompleted ? 'unlocked' : ''; ?>">
                                <?php echo "$displayCurr / $target"; ?> (<?php echo "$perc%"; ?>)
                            </span>
                        </div>
                        <p class="achievement-desc"><?php echo htmlspecialchars($ach['desc']); ?></p>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill <?php echo $isCompleted ? 'completed' : ''; ?>" style="width: <?php echo $perc; ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Modal de Adicionar Livro -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>📚 Adicionar Livro</h2>
                <button id="btn-close-modal" class="close-btn" type="button">&times;</button>
            </div>

            <div class="catalog-helper">
                <span>Falta inspiração ou dados do livro?</span>
                <a href="https://drivedepobre.com/livros" target="_blank" rel="noopener noreferrer">
                    🔍 Pesquisar no Catálogo ↗
                </a>
            </div>

            <form action="index.php" method="POST">
                <input type="hidden" name="add_book" value="1">
                <div class="input-group">
                    <label for="title">Título</label>
                    <input type="text" id="title" name="title" placeholder="Ex: Dom Casmurro" required>
                </div>
                <div class="input-group">
                    <label for="author">Autor</label>
                    <input type="text" id="author" name="author" placeholder="Ex: Machado de Assis" required>
                </div>
                <div class="input-group">
                    <label for="year">Ano de Publicação</label>
                    <input type="number" id="year" name="year" placeholder="Ex: 1899" required>
                </div>
                <div class="input-group">
                    <label>Status</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="status" value="Quero Ler" checked>
                            <span class="status-tag status-quero-ler">Quero Ler</span>
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="status" value="Lendo">
                            <span class="status-tag status-lendo">Lendo</span>
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="status" value="Lido">
                            <span class="status-tag status-lido">Lido</span>
                        </label>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" id="btn-cancel" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Adicionar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const searchInput = document.getElementById("search");
        const filterBtns = document.querySelectorAll(".filter-btn");
        const rows = document.querySelectorAll("#book-list tr[data-title]");

        let currentFilter = "Todos";
        let searchQuery = "";

        function filterTable() {
            rows.forEach(row => {
                const title = row.getAttribute("data-title");
                const author = row.getAttribute("data-author");
                const status = row.getAttribute("data-status");
                const matchesFilter = currentFilter === "Todos" || status === currentFilter;
                const matchesSearch = title.includes(searchQuery) || author.includes(searchQuery);
                row.style.display = (matchesFilter && matchesSearch) ? "" : "none";
            });
        }

        searchInput.addEventListener("input", (e) => {
            searchQuery = e.target.value.toLowerCase();
            filterTable();
        });

        filterBtns.forEach(btn => {
            btn.addEventListener("click", () => {
                filterBtns.forEach(b => b.classList.remove("active"));
                btn.classList.add("active");
                currentFilter = btn.getAttribute("data-filter");
                filterTable();
            });
        });

        function updateBookStatus(bookId, selectElement) {
            const newStatus = selectElement.value;
            selectElement.className = "status-select ";
            if (newStatus === "Lido") selectElement.classList.add("status-lido");
            else if (newStatus === "Lendo") selectElement.classList.add("status-lendo");
            else selectElement.classList.add("status-quero-ler");

            const row = selectElement.closest("tr");
            row.setAttribute("data-status", newStatus);

            fetch("index.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `action=update_status&book_id=${bookId}&status=${encodeURIComponent(newStatus)}`
            }).then(() => {
                window.location.reload();
            });
        }

        const modal = document.getElementById("modal");
        const btnOpenModal = document.getElementById("btn-open-modal");
        const btnCloseModal = document.getElementById("btn-close-modal");
        const btnCancel = document.getElementById("btn-cancel");
        function toggleModal() { modal.classList.toggle("show"); }
        btnOpenModal.addEventListener("click", toggleModal);
        btnCloseModal.addEventListener("click", toggleModal);
        btnCancel.addEventListener("click", toggleModal);

        const achievementsModal = document.getElementById("achievements-modal");
        const btnOpenAchievements = document.getElementById("btn-open-achievements");
        const btnCloseAchievements = document.getElementById("btn-close-achievements");
        const notificationBadge = document.getElementById("notification-badge");

        const userStorageKey = "bibliohome_viewed_count_<?php echo $user_id; ?>";
        const totalUnlockedNow = parseInt(btnOpenAchievements.getAttribute("data-unlocked-count"), 10) || 0;

        let lastViewedCount = parseInt(localStorage.getItem(userStorageKey), 10);
        if (isNaN(lastViewedCount)) {
            lastViewedCount = totalUnlockedNow;
            localStorage.setItem(userStorageKey, totalUnlockedNow);
        }

        const newAchievementsCount = totalUnlockedNow - lastViewedCount;
        if (newAchievementsCount > 0) {
            notificationBadge.textContent = newAchievementsCount;
            notificationBadge.style.display = "flex";
        }

        function toggleAchievementsModal() {
            achievementsModal.classList.toggle("show");
            localStorage.setItem(userStorageKey, totalUnlockedNow);
            notificationBadge.style.display = "none";
        }

        btnOpenAchievements.addEventListener("click", toggleAchievementsModal);
        btnCloseAchievements.addEventListener("click", toggleAchievementsModal);

        window.addEventListener("click", (e) => {
            if (e.target === achievementsModal) achievementsModal.classList.remove("show");
            if (e.target === modal) modal.classList.remove("show");
        });
    </script>
</body>
</html>