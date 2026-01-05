<?php

namespace App\Models;

use PDO;

/**
 * Class Apple
 * @package App\Models
 */
class Apple
{
    public const STATUS_ON_TREE = 'on_tree';
    public const STATUS_ON_GROUND = 'on_ground';
    public const STATUS_ROTTEN = 'rotten';

    private PDO $pdo;

    public int $id;
    public string $color;
    public int $created_at;
    public ?int $fell_at;
    public float $eaten_percent;

    /**
     * Apple constructor.
     * @param array $data
     * @param \PDO|null $pdo
     */
    public function __construct(array $data = [], ?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? self::getDefaultConnection();
        if (!empty($data)) {
            $this->hydrate($data);
        }
    }

    /**
     * @return \PDO
     */
    private static function getDefaultConnection(): PDO
    {
        static $pdo;
        if (!$pdo) {
            $cfg = require __DIR__ . '/../config/database.php';
            $pdo = new PDO(
                "mysql:host={$cfg['host']};dbname={$cfg['dbname']};charset=utf8",
                $cfg['user'],
                $cfg['pass']
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }
        return $pdo;
    }

    /**
     * @param array $data
     */
    private function hydrate(array $data): void
    {
        $this->id = (int)($data['id'] ?? 0);
        $this->color = $data['color'];
        $this->created_at = (int)$data['created_at'];
        $this->fell_at = $data['fell_at'] ? (int)$data['fell_at'] : null;
        $this->eaten_percent = (float)($data['eaten_percent'] ?? 0.0);
    }

    /**
     * @return string
     */
    public function getStatus(): string
    {
        if ($this->fell_at === null) {
            return self::STATUS_ON_TREE;
        }
        if (time() - $this->fell_at > 5 * 3600) {
            return self::STATUS_ROTTEN;
        }
        return self::STATUS_ON_GROUND;
    }

    /**
     * @return bool
     */
    public function isRotten(): bool
    {
        return $this->getStatus() === self::STATUS_ROTTEN;
    }

    /**
     * @return bool
     */
    public function canEat(): bool
    {
        return $this->getStatus() === self::STATUS_ON_GROUND;
    }

    /**
     *  @return void
     */
    public function fallToGround(): void
    {
        if ($this->getStatus() !== self::STATUS_ON_TREE) {
            throw new \DomainException('Яблоко уже не на дереве');
        }
        $this->fell_at = time();
        $stmt = $this->pdo->prepare('UPDATE apple SET fell_at = ? WHERE id = ?');
        $stmt->execute([$this->fell_at, $this->id]);
    }

    /**
     *  @return void
     */
    public function eat(float $percent): void
    {
        if (!$this->canEat()) {
            if ($this->getStatus() === self::STATUS_ON_TREE) {
                throw new \DomainException('Съесть нельзя, яблоко на дереве');
            }
            throw new \DomainException('Яблоко испорчено, есть нельзя');
        }
        if ($percent <= 0 || $this->eaten_percent + $percent > 100) {
            throw new \InvalidArgumentException('Некорректный процент');
        }

        $this->eaten_percent += $percent;
        $stmt = $this->pdo->prepare('UPDATE apple SET eaten_percent = ? WHERE id = ?');
        $stmt->execute([$this->eaten_percent, $this->id]);

        if ($this->eaten_percent >= 100) {
            $this->delete();
        }
    }

    /**
     *  @return void
     */
    public function delete(): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM apple WHERE id = ?');
        $stmt->execute([$this->id]);
    }

    // === СТАТИЧЕСКИЕ МЕТОДЫ ===
    /**
     * @return array
     */
    public static function findAll(): array
    {
        $pdo = self::getDefaultConnection();
        $stmt = $pdo->query('SELECT * FROM apple ORDER BY id DESC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($row) => new self($row, $pdo), $rows);
    }

    /**
     * @return static
     */
    public static function createRandom(): self
    {
        $pdo = self::getDefaultConnection();
        $colors = ['red', 'green', 'yellow'];
        $color = $colors[array_rand($colors)];
        $created_at = time() - random_int(0, 86400);

        $stmt = $pdo->prepare('
            INSERT INTO apple (color, created_at, fell_at, eaten_percent)
            VALUES (?, ?, NULL, 0.00)
        ');
        $stmt->execute([$color, $created_at]);

        return new self([
            'id' => (int)$pdo->lastInsertId(),
            'color' => $color,
            'created_at' => $created_at,
            'fell_at' => null,
            'eaten_percent' => 0.0,
        ], $pdo);
    }

    /**
     * @param int $id
     * @return static|null
     */
    public static function find(int $id): ?self
    {
        $pdo = self::getDefaultConnection();
        $stmt = $pdo->prepare('SELECT * FROM apple WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? new self($row, $pdo) : null;
    }
}