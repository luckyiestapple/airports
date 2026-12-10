<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class WisataApiTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private string $apiKey = 'wisata-test-key-0123456789-abcdefgh';

    private array $previousEnv;

    private array $previousServer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousEnv = [
            'exists' => array_key_exists('API_KEY', $_ENV),
            'value'  => $_ENV['API_KEY'] ?? null,
        ];
        $this->previousServer = [
            'exists' => array_key_exists('API_KEY', $_SERVER),
            'value'  => $_SERVER['API_KEY'] ?? null,
        ];
        $_ENV['API_KEY'] = $this->apiKey;
        $_SERVER['API_KEY'] = $this->apiKey;

        $this->createSchema();
    }

    protected function tearDown(): void
    {
        if ($this->previousEnv['exists']) {
            $_ENV['API_KEY'] = $this->previousEnv['value'];
        } else {
            unset($_ENV['API_KEY']);
        }

        if ($this->previousServer['exists']) {
            $_SERVER['API_KEY'] = $this->previousServer['value'];
        } else {
            unset($_SERVER['API_KEY']);
        }

        parent::tearDown();
    }

    public function testPlacesCrudAndPagination(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->apiKey])
            ->get('/api/places')
            ->assertStatus(401);

        $created = $this->withApiKey()
            ->withBodyFormat('json')
            ->post('/api/places', [
                'place_name' => 'Pantai Contoh',
                'category'   => 'Alam',
                'city'       => 'Bali',
                'price'      => 25000,
            ]);

        $created->assertStatus(201);
        $place = json_decode($created->getJSON(), true)['data'];

        $list = $this->withApiKey()->get('/api/places?page=1&per_page=1');
        $list->assertStatus(200);
        $list->assertJSONFragment([
            'total'    => 1,
            'page'     => 1,
            'per_page' => 1,
        ]);

        $updated = $this->withApiKey()
            ->withBodyFormat('json')
            ->patch('/api/places/' . $place['place_id'], ['city' => 'Lombok']);
        $updated->assertStatus(200);
        $updated->assertJSONFragment(['data' => ['city' => 'Lombok']]);

        $this->withApiKey()
            ->delete('/api/places/' . $place['place_id'])
            ->assertStatus(200);
    }

    public function testRatingsRequireValidRelatedRecordsAndRange(): void
    {
        $placeId = $this->insertPlace();
        $userResponse = $this->withApiKey()
            ->withBodyFormat('json')
            ->post('/api/users', [
                'location' => 'Bandung, Jawa Barat',
                'age'      => 25,
            ]);
        $userResponse->assertStatus(201);
        $userId = json_decode($userResponse->getJSON(), true)['data']['user_id'];

        $users = $this->withApiKey()
            ->get('/api/users?q=Bandung&page=1&per_page=1');
        $users->assertStatus(200);
        $users->assertJSONFragment(['total' => 1, 'page' => 1, 'per_page' => 1]);

        $this->withApiKey()
            ->withBodyFormat('json')
            ->post('/api/ratings', [
                'user_id'      => $userId,
                'place_id'     => $placeId,
                'place_rating' => 6,
            ])
            ->assertStatus(400);

        $created = $this->withApiKey()
            ->withBodyFormat('json')
            ->post('/api/ratings', [
                'user_id'      => $userId,
                'place_id'     => $placeId,
                'place_rating' => 5,
            ]);

        $created->assertStatus(201);
        $this->assertSame(5, json_decode($created->getJSON(), true)['data']['place_rating']);

        $this->withApiKey()
            ->withBodyFormat('json')
            ->post('/api/ratings', [
                'user_id'      => 999,
                'place_id'     => $placeId,
                'place_rating' => 4,
            ])
            ->assertStatus(400);
    }

    public function testWisataSeederIsIdempotent(): void
    {
        $seeder = Database::seeder('tests');
        $seeder->setSilent(true);
        $seeder->call('App\\Database\\Seeds\\WisataSeeder');
        $seeder->call('App\\Database\\Seeds\\WisataSeeder');

        $db = Database::connect('tests');

        $this->assertSame(3, $db->table('places')->countAllResults());
        $this->assertSame(2, $db->table('users')->countAllResults());
        $this->assertSame(2, $db->table('ratings')->countAllResults());
    }

    private function withApiKey(): self
    {
        return $this->withHeaders(['X-API-Key' => $this->apiKey]);
    }

    private function createSchema(): void
    {
        $forge = Database::forge('tests');
        $forge->dropTable('ratings', true);
        $forge->dropTable('users', true);
        $forge->dropTable('places', true);

        $forge->addField([
            'place_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'place_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => false],
            'category'   => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false],
            'city'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => false],
            'price'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0, 'null' => false],
        ]);
        $forge->addKey('place_id', true);
        $forge->addUniqueKey('place_name', 'places_name_unique');
        $forge->createTable('places');

        $forge->addField([
            'user_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'location' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false],
            'age'      => ['type' => 'INT', 'null' => false],
        ]);
        $forge->addKey('user_id', true);
        $forge->createTable('users');

        $forge->addField([
            'rating_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'user_id'      => ['type' => 'INT', 'null' => false],
            'place_id'     => ['type' => 'INT', 'null' => false],
            'place_rating' => ['type' => 'INT', 'null' => false],
        ]);
        $forge->addKey('rating_id', true);
        $forge->addForeignKey('user_id', 'users', 'user_id', 'CASCADE', 'RESTRICT');
        $forge->addForeignKey('place_id', 'places', 'place_id', 'CASCADE', 'RESTRICT');
        $forge->createTable('ratings');
    }

    private function insertPlace(): int
    {
        $db = Database::connect('tests');
        $db->table('places')->insert([
            'place_name' => 'Tempat Test',
            'category'   => 'Alam',
            'city'       => 'Bali',
            'price'      => 10000,
        ]);

        return (int) $db->insertID();
    }

}
