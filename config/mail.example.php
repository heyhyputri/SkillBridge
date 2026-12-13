<?php
// Salin file ini menjadi config/mail.local.php lalu isi dengan kredensial SMTP ASLI.
// Contoh Gmail (wajib "Sandi Aplikasi", bukan password Gmail biasa):
//   host: smtp.gmail.com | port: 587 | encryption: tls
//   username & from_email: alamat Gmail Anda
return [
    'host' => 'smtp.example.com',
    'port' => 587,
    'username' => 'your-smtp-username',
    'password' => 'your-smtp-password',
    'encryption' => 'tls', // 'tls' untuk port 587, 'ssl' untuk port 465
    'from_email' => 'no-reply@example.com',
    'from_name' => 'SkillBridge',
    'base_url' => 'http://127.0.0.1:8080', // gunakan http://localhost/SkillBridge jika memakai Apache/XAMPP
];
