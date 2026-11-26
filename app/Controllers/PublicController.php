<?php

/**
 * Контроллер публичных страниц (главная витрина и таблица лидеров).
 */

class PublicController 
{
    /**
     * Репозиторий рейтинга игроков.
     *
     * @var LeaderboardRepository
     */
    private LeaderboardRepository $leaderboard;
    /**
     * Шаблонизатор Twig.
     *
     * @var \Twig\Environment
     */
    private \Twig\Environment $twig;
    /**
     * Репозиторий противников (опционально).
     *
     * @var EnemyRepository|null
     */
    private ?EnemyRepository $enemies;
    /**
     * Репозиторий предметов (опционально).
     *
     * @var ItemRepository|null
     */
    private ?ItemRepository $items;

    /**
     * Создаёт экземпляр контроллера публичных страниц.
     *
     * @param LeaderboardRepository $leaderboard Репозиторий рейтинга игроков.
     * @param \Twig\Environment $twig Шаблонизатор Twig.
     * @param EnemyRepository|null $enemies Репозиторий противников.
     * @param ItemRepository|null $items Репозиторий предметов.
     */
    public function __construct(
        LeaderboardRepository $leaderboard,
        \Twig\Environment $twig,
        ?EnemyRepository $enemies = null,
        ?ItemRepository $items = null
    ) {
        $this->leaderboard = $leaderboard;
        $this->twig = $twig;
        $this->enemies = $enemies;
        $this->items = $items;
    }

/**
     * Отображает главную страницу с топ-игроками, списком противников и предметами (с учётом фильтров).
     *
     * @return void
     */
    public function home(): void
    {
        $filters = [];

        foreach (['name', 'type', 'rarity'] as $key) {
            $value = $_GET[$key] ?? '';
            $filters[$key] = is_string($value) ? trim($value) : '';
        }

        $hasFilters = $filters['name'] !== '' || $filters['type'] !== '' || $filters['rarity'] !== '';

        $items = $this->items === null ? [] : ($hasFilters
            ? $this->items->search($filters)
            : array_slice($this->items->getAll(), 0, 6));

        echo $this->twig->render('public/home.twig', [
            'players' => array_slice($this->leaderboard->getTopPlayers(), 0, 5),
            'enemies' => $this->enemies === null ? [] : $this->enemies->getAll(),
            'items' => $items,
            'filters' => $filters,
            'has_filters' => $hasFilters
        ]);
    }

    /**
     * Отображает страницу таблицы лидеров.
     *
     * @return void
     */
    public function leaderboard(): void 
    {
        $players = $this->leaderboard->getTopPlayers();

        echo $this->twig->render('leaderboard/index.twig', [
            'players' => $players
        ]);
    }
}
