<?php

namespace App\Controllers;

use App\Models\Apple;
use App\Services\AuthService;
use Latte\Engine;

/**
 * Class AppleController
 * @package App\Controllers
 */
class AppleController extends BaseController
{

    /**
     * AppleController constructor.
     * @param \Latte\Engine $latte
     */
    public function __construct(Engine $latte)
    {
        parent::__construct($latte);
        AuthService::requireAuth(); // защищаем все действия
    }

    /**
     * Route: /
     */
    public function index()
    {
        $apples = Apple::findAll();

        $prepareUrl = [
            'generate' => $this->route('generate'),
            'fall' => function ($id) { return $this->route('fall', ['id' => $id]); },
            'eat' => function ($id) { return $this->route('eat', ['id' => $id]); },
        ];

        // $this->latte->render() -- abs path set + render
        $this->render('index.latte', [
            'apples' => $apples,
            'urls' => $prepareUrl,
            'error' => $_SESSION['error'] ?? null,
        ]);
        unset($_SESSION['error']);
    }

    /**
     * Route: /generate
     */
    public function generate()
    {
        $count = max(1, min((int)($_GET['count'] ?? 5), 20));
        for ($i = 0; $i < $count; $i++) {
            Apple::createRandom();
        }

        $this->redirect('index');
    }

    /**
     * Route: /fall
     */
    public function fall()
    {
        $id = (int)($_GET['id'] ?? 0);
        $apple = Apple::find($id);
        if (!$apple) {
            http_response_code(404);
            exit('Яблоко не найдено');
        }

        try {
            $apple->fallToGround();
        } catch (\Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        $this->redirect('index');
    }

    /**
     * Route: /eat
     */
    public function eat()
    {
        $id = (int)($_GET['id'] ?? 0);
        $percent = (float)($_GET['percent'] ?? 0);
        $apple = Apple::find($id);
        if (!$apple) {
            http_response_code(404);
            exit('Яблоко не найдено');
        }

        try {
            $apple->eat($percent);
        } catch (\Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        $this->redirect('index');
    }
}