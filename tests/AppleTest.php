<?php
use App\Models\Apple;
use PHPUnit\Framework\TestCase;

/**
 * Class AppleTest
 */
class AppleTest extends TestCase
{
    private static PDO $pdo;
    private static string $originalDbName;

    public static function setUpBeforeClass(): void
    {
        // Подключаемся к тестовой БД (создайте её отдельно!)
        $cfg = require __DIR__ . '/../app/config/database.php';
        self::$originalDbName = $cfg['dbname'];
        $cfg['dbname'] = 'f_apples_test'; // ← отдельная тестовая БД!!!!

        self::$pdo = new PDO(
            "mysql:host={$cfg['host']};dbname={$cfg['dbname']};charset=utf8",
            $cfg['user'],
            $cfg['pass']
        );
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Очищаем таблицу перед тестами
        self::$pdo->exec('TRUNCATE TABLE apple');
    }

    protected function tearDown(): void
    {
        // Очищаем после каждого теста
        self::$pdo->exec('TRUNCATE TABLE apple');
    }

    public function testCreateApple()
    {
        $apple = Apple::createRandom();
        $this->assertGreaterThan(0, $apple->id);
        $this->assertContains($apple->color, ['red', 'green', 'yellow']);

        // remove tested apple.
        $apple->delete();
    }

    public function testCannotEatWhileOnTree()
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Съесть нельзя, яблоко на дереве');

        $apple = Apple::createRandom();
        $apple->eat(10);

        // remove tested apple.
        $apple->delete();
    }

    public function testFallAndEat()
    {
        $apple = Apple::createRandom();
        $apple->fallToGround();

        $this->assertEquals(Apple::STATUS_ON_GROUND, $apple->getStatus());

        $apple->eat(30);
        $this->assertEquals(30.0, $apple->eaten_percent);

        // remove tested apple.
        $apple->delete();
    }

    public function testFullyEatenDeletes()
    {
        $apple = Apple::createRandom();
        $apple->fallToGround();
        $apple->eat(100);

        $found = Apple::find($apple->id);
        $this->assertNull($found);

        // remove tested apple.
        $apple->delete();
    }

    public function testRottenAfterFiveHours()
    {
        $apple = Apple::createRandom();
        $apple->fallToGround();

        // Подделываем fell_at на 6 часов назад
        $apple->fell_at = ($apple->fell_at - (8 * 3600));

        // НЕ Перезагружаем объект
        //$apple = Apple::find($apple->id);


        $this->assertEquals(Apple::STATUS_ROTTEN, $apple->getStatus());

        // Попытка съесть яблоко на земле
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Яблоко испорчено, есть нельзя');
        $apple->eat(10);

        // remove tested apple.
        $apple->delete();
    }
}