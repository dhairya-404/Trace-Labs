<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\Event;

class TimelineController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }

        $events = Event::getByInvestigation($id);
        $files = Investigation::getFiles($id);
        $providedDigest = (string)$request->get('sha256', '');
        $importedSha256 = null;
        foreach ($files as $file) {
            if (preg_match('/^[a-f0-9]{64}$/', $providedDigest) && hash_equals((string)$file['sha256_hash'], $providedDigest)) {
                $importedSha256 = $providedDigest;
                break;
            }
        }

        $this->view('timeline/index', [
            'pageTitle' => "Timeline — {$investigation['title']}",
            'investigation' => $investigation,
            'events' => $events,
            'files' => $files,
            'importedSha256' => $importedSha256,
            'rejectedCount' => max(0, (int)$request->get('rejected', 0))
        ]);
    }

    public function data(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id, true);
        if (!$investigation) {
            return;
        }

        $items = Event::getVisTimelineItems($id);

        $groups = [
            [
                'id' => 'AUTH',
                'content' => '<div class="tl-group-header"><i class="bi bi-person-badge text-primary me-2"></i><strong>Authentication</strong><div class="tl-group-sub">Logins, Sessions & Access</div></div>',
                'order' => 1
            ],
            [
                'id' => 'NETWORK',
                'content' => '<div class="tl-group-header"><i class="bi bi-hdd-network text-warning me-2"></i><strong>Network Flows</strong><div class="tl-group-sub">Firewall & Perimeter Egress</div></div>',
                'order' => 2
            ],
            [
                'id' => 'SYSTEM',
                'content' => '<div class="tl-group-header"><i class="bi bi-terminal text-info me-2"></i><strong>Host & Files</strong><div class="tl-group-sub">File Access & Operations</div></div>',
                'order' => 3
            ]
        ];

        $this->json([
            'items' => $items,
            'groups' => $groups
        ]);
    }

    public function eventDetails(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id, true);
        if (!$investigation) {
            return;
        }

        $eventId = (int)$params['eventId'];
        $event = Event::findById($eventId);

        if (!$event || (int)$event['investigation_id'] !== $id) {
            $this->json(['error' => 'Event not found'], 404);
            return;
        }

        $this->json($event);
    }
}
