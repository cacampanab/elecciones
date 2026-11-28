<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ReleaseDeletedUserIdentifiers extends Migration
{
    public function up()
    {
        // Los usuarios con eliminación lógica conservan su fila para auditoría,
        // pero liberan usuario, email y cédula para que se puedan reutilizar.
        $users = $this->db->table('users')
            ->select('id, username')
            ->where('deleted_at IS NOT NULL', null, false)
            ->get()
            ->getResult();

        foreach ($users as $user) {
            $id = (int)$user->id;
            $suffix = substr(hash('sha256', $user->username . $id . microtime(true) . random_int(1000, 9999)), 0, 8);

            $this->db->table('users')->where('id', $id)->update([
                'username' => 'deleted_' . $id . '_' . $suffix,
                'email' => 'deleted_' . $id . '_' . $suffix . '@deleted.local',
                'cedula' => null,
                'is_active' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        // No se revierte: los identificadores ya fueron liberados.
    }
}
