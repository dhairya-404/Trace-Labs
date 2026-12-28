<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\Entity;

class GraphController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }

        $explorer = Entity::getExplorerData($id);

        $this->view('graph/index', [
            'pageTitle' => "Entity Explorer — {$investigation['title']}",
            'investigation' => $investigation,
            'entities' => $explorer['entities'],
            'links' => $explorer['links'],
            'summary' => $explorer['summary'],
        ]);
    }

    public function data(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id, true);
        if (!$investigation) {
            return;
        }

        $elements = Entity::getCytoscapeElements($id);
        $this->json($elements);
    }
}
