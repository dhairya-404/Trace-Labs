<?php
declare(strict_types=1);

namespace Tracelabs\Models;

use Tracelabs\Core\Database;

class Entity
{
    public static function getByInvestigation(int $invId): array
    {
        return Database::fetchAll(
            "SELECT * FROM entities WHERE investigation_id = :inv_id ORDER BY event_count DESC",
            ['inv_id' => $invId]
        );
    }

    /**
     * Formats entities & links into Cytoscape.js graph elements
     */
    public static function getCytoscapeElements(int $invId): array
    {
        $entities = Database::fetchAll(
            "SELECT * FROM entities WHERE investigation_id = :inv_id",
            ['inv_id' => $invId]
        );

        $links = Database::fetchAll(
            "SELECT el.*, s.value as source_val, s.type as source_type, t.value as target_val, t.type as target_type
             FROM entity_links el
             JOIN entities s ON el.source_entity_id = s.id AND s.investigation_id = el.investigation_id
             JOIN entities t ON el.target_entity_id = t.id AND t.investigation_id = el.investigation_id
             WHERE el.investigation_id = :inv_id",
            ['inv_id' => $invId]
        );

        $elements = [];

        // Check which entities are associated with flagged anomalies
        $flaggedEntities = Database::fetchAll(
            "SELECT DISTINCT e.account, e.ip_address, e.device_id
             FROM active_findings f
             JOIN events e ON f.event_id = e.id AND f.investigation_id = e.investigation_id
             WHERE f.investigation_id = :inv_id",
            ['inv_id' => $invId]
        );

        $anomalyValues = [];
        foreach ($flaggedEntities as $fe) {
            $anomalyValues['account'][$fe['account']] = true;
            $anomalyValues['ip'][$fe['ip_address']] = true;
            $anomalyValues['device'][$fe['device_id']] = true;
        }

        // Add Nodes
        foreach ($entities as $ent) {
            $isSuspect = isset($anomalyValues[$ent['type']][$ent['value']]);
            $color = match($ent['type']) {
                'account' => $isSuspect ? '#ef4444' : '#3b82f6',
                'ip' => $isSuspect ? '#f97316' : '#10b981',
                'device' => $isSuspect ? '#dc2626' : '#8b5cf6',
                default => '#6b7280'
            };

            $elements[] = [
                'data' => [
                    'id' => 'ent_' . $ent['id'],
                    'label' => $ent['value'],
                    'type' => $ent['type'],
                    'event_count' => (int)$ent['event_count'],
                    'first_seen' => $ent['first_seen'],
                    'last_seen' => $ent['last_seen'],
                    'is_suspect' => $isSuspect,
                    'node_color' => $color
                ]
            ];
        }

        // Add Edges
        foreach ($links as $link) {
            $elements[] = [
                'data' => [
                    'id' => 'link_' . $link['id'],
                    'source' => 'ent_' . $link['source_entity_id'],
                    'target' => 'ent_' . $link['target_entity_id'],
                    'label' => $link['relation_type'],
                    'weight' => (int)$link['weight']
                ]
            ];
        }

        return $elements;
    }

    /**
     * Returns enriched entities and correlation links for the Splunk-style Entity Data Explorer.
     */
    public static function getExplorerData(int $invId): array
    {
        $entities = Database::fetchAll(
            "SELECT * FROM entities WHERE investigation_id = :inv_id ORDER BY event_count DESC, value ASC",
            ['inv_id' => $invId]
        );

        $links = Database::fetchAll(
            "SELECT el.id, el.source_entity_id, el.target_entity_id, el.relation_type, el.weight, el.event_id,
                    s.value AS source_value, s.type AS source_type,
                    t.value AS target_value, t.type AS target_type
             FROM entity_links el
             JOIN entities s ON el.source_entity_id = s.id AND s.investigation_id = el.investigation_id
             JOIN entities t ON el.target_entity_id = t.id AND t.investigation_id = el.investigation_id
             WHERE el.investigation_id = :inv_id
             ORDER BY el.weight DESC, el.id ASC",
            ['inv_id' => $invId]
        );

        $flaggedRows = Database::fetchAll(
            "SELECT DISTINCT e.account, e.ip_address, e.device_id
             FROM active_findings f
             JOIN events e ON f.event_id = e.id AND f.investigation_id = e.investigation_id
             WHERE f.investigation_id = :inv_id",
            ['inv_id' => $invId]
        );

        $flaggedValues = [];
        foreach ($flaggedRows as $row) {
            foreach (['account'=>'account', 'ip'=>'ip_address', 'device'=>'device_id'] as $type => $col) {
                $val = (string)($row[$col] ?? '');
                if ($val !== '') {
                    $flaggedValues[$type][$val] = true;
                }
            }
        }

        $adjacency = [];
        foreach ($links as $link) {
            $srcId = (int)$link['source_entity_id'];
            $tgtId = (int)$link['target_entity_id'];

            $adjacency[$srcId][] = [
                'entity_id' => $tgtId,
                'value' => (string)$link['target_value'],
                'type' => (string)$link['target_type'],
                'relation_type' => (string)$link['relation_type'],
                'weight' => (int)$link['weight'],
                'direction' => 'out',
            ];
            $adjacency[$tgtId][] = [
                'entity_id' => $srcId,
                'value' => (string)$link['source_value'],
                'type' => (string)$link['source_type'],
                'relation_type' => (string)$link['relation_type'],
                'weight' => (int)$link['weight'],
                'direction' => 'in',
            ];
        }

        $entityRows = [];
        $totalEvents = 0;
        $flaggedCount = 0;
        $typeCounts = [];

        foreach ($entities as $ent) {
            $entId = (int)$ent['id'];
            $type = (string)$ent['type'];
            $value = (string)$ent['value'];
            $eventCount = (int)$ent['event_count'];
            $isSuspect = isset($flaggedValues[$type][$value]);
            $neighbors = $adjacency[$entId] ?? [];

            $totalEvents += $eventCount;
            if ($isSuspect) {
                $flaggedCount++;
            }
            $typeCounts[$type] = ($typeCounts[$type] ?? 0) + 1;

            $entityRows[] = [
                'id' => $entId,
                'type' => $type,
                'value' => $value,
                'event_count' => $eventCount,
                'link_count' => count($neighbors),
                'first_seen' => (string)$ent['first_seen'],
                'last_seen' => (string)$ent['last_seen'],
                'is_suspect' => $isSuspect,
                'neighbors' => $neighbors,
            ];
        }

        $linkRows = [];
        $relationCounts = [];
        foreach ($links as $link) {
            $rel = (string)$link['relation_type'];
            $srcSuspect = isset($flaggedValues[$link['source_type']][$link['source_value']]);
            $tgtSuspect = isset($flaggedValues[$link['target_type']][$link['target_value']]);
            $relationCounts[$rel] = ($relationCounts[$rel] ?? 0) + 1;

            $linkRows[] = [
                'id' => (int)$link['id'],
                'source_entity_id' => (int)$link['source_entity_id'],
                'source_value' => (string)$link['source_value'],
                'source_type' => (string)$link['source_type'],
                'target_entity_id' => (int)$link['target_entity_id'],
                'target_value' => (string)$link['target_value'],
                'target_type' => (string)$link['target_type'],
                'relation_type' => $rel,
                'weight' => (int)$link['weight'],
                'is_suspect' => $srcSuspect || $tgtSuspect,
            ];
        }

        return [
            'entities' => $entityRows,
            'links' => $linkRows,
            'summary' => [
                'total_entities' => count($entityRows),
                'flagged_entities' => $flaggedCount,
                'normal_entities' => count($entityRows) - $flaggedCount,
                'total_links' => count($linkRows),
                'total_events' => $totalEvents,
                'type_counts' => $typeCounts,
                'relation_counts' => $relationCounts,
            ],
        ];
    }
}
