<?php
// =======================================
// اسم الملف: OwnedByUser.php
// الوصف: عقد واجهة — OwnedByUser
// =======================================



namespace App\Contracts;

/**
 * Models with a `user_id` creator/owner column; non-admins may only act on their own rows.
 */
interface OwnedByUser {}
