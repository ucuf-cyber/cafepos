<?php

return [
    'required' => ':Attribute wajib diisi.',
    'email' => ':Attribute harus berupa alamat email.',
    'unique' => ':Attribute sudah dipakai.',
    'exists' => ':Attribute tidak ditemukan.',
    'in' => ':Attribute tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'numeric' => ':Attribute harus berupa angka.',
    'string' => ':Attribute harus berupa teks.',
    'boolean' => ':Attribute harus ya atau tidak.',
    'array' => ':Attribute tidak valid.',
    'image' => ':Attribute harus berupa gambar.',
    'mimes' => ':Attribute harus berformat: :values.',
    'uploaded' => ':Attribute gagal diunggah. Ukurannya mungkin terlalu besar.',
    'max' => [
        'array' => ':Attribute maksimal :max.',
        'file' => ':Attribute maksimal :max KB.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'array' => ':Attribute minimal :min.',
        'file' => ':Attribute minimal :min KB.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'attributes' => [
        'name' => 'nama', 'price' => 'harga', 'category_id' => 'kategori', 'description' => 'deskripsi',
        'stock_qty' => 'stok', 'stock_alert_min' => 'batas minimum', 'qty_change' => 'perubahan stok', 'reason' => 'alasan',
        'images' => 'foto', 'images.*' => 'foto', 'qris_image' => 'gambar QRIS', 'icon' => 'ikon', 'sort_order' => 'urutan',
        'table_number' => 'nomor meja', 'capacity' => 'kapasitas', 'role' => 'peran', 'items' => 'pesanan', 'notes' => 'catatan',
        'bank_name' => 'nama bank', 'account_number' => 'nomor rekening', 'account_name' => 'atas nama', 'payment_method' => 'metode pembayaran',
    ],
];
