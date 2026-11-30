<?php

namespace App\Controllers;

use Config\Database;

class Home extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();

        $stacks = [];
        try {
            if ($db->tableExists('stacks')) {
                $stacks = $db->query(
                    'SELECT s.*,
                        (SELECT COUNT(*) FROM categories c WHERE c.stack_id = s.id) AS cat_count,
                        (SELECT COUNT(*) FROM entries e
                            JOIN categories c ON e.category_id = c.id
                            WHERE c.stack_id = s.id) AS entry_count
                     FROM stacks s
                     ORDER BY s.sort, s.id'
                )->getResultArray();
            }
        } catch (Throwable $e) {
            $stacks = [];
        }

        $stats = [
            'stacks'  => count($stacks),
            'cats'    => 0,
            'entries' => 0,
        ];

        try {
            if ($db->tableExists('categories')) {
                $stats['cats'] = (int)$db->table('categories')->countAllResults();
            }
            if ($db->tableExists('entries')) {
                $stats['entries'] = (int)$db->table('entries')->countAllResults();
            }
        } catch (Throwable $e) {
            // 数据库未就绪时保留空统计
        }

        $groups = [];
        foreach ($stacks as $st) {
            $groups[(string)$st['grp']][] = $st;
        }

        return $this->render('home', [
            'groups' => $groups,
            'stats'  => $stats,
        ]);
    }
}
