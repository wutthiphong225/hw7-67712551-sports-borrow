<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (isset($_SESSION['user'])) {
    header('Location: /dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | ระบบยืมอุปกรณ์กีฬา</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; }
    </style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-slate-800 rounded-2xl shadow-lg p-8 border border-slate-700">
        <h1 class="text-2xl font-bold text-white mb-2">เข้าสู่ระบบ</h1>
        <p class="text-slate-400 text-sm mb-6">ระบบยืม-คืนอุปกรณ์กีฬา</p>

        <form id="loginForm" class="space-y-4">
            <div>
                <label for="username" class="block text-slate-300 text-sm mb-2">ชื่อผู้ใช้</label>
                <input id="username" name="username" type="text" required
                    class="w-full px-4 py-3 rounded-lg bg-slate-900 border border-slate-700 text-white outline-none focus:border-cyan-500">
            </div>
            <div>
                <label for="password" class="block text-slate-300 text-sm mb-2">รหัสผ่าน</label>
                <input id="password" name="password" type="password" required
                    class="w-full px-4 py-3 rounded-lg bg-slate-900 border border-slate-700 text-white outline-none focus:border-cyan-500">
            </div>
            <button id="btnSubmit" type="submit"
                class="w-full bg-cyan-600 hover:bg-cyan-500 text-white font-semibold py-3 rounded-lg transition">
                เข้าสู่ระบบ
            </button>
        </form>
    </div>

    <script>
        $('#loginForm').on('submit', function (event) {
            event.preventDefault();

            const btn = $('#btnSubmit');
            const username = $('#username').val().trim();
            const password = $('#password').val();

            btn.prop('disabled', true).text('กำลังตรวจสอบ...');

            $.ajax({
                url: '/api/login_action.php',
                method: 'POST',
                dataType: 'json',
                data: { username, password }
            }).done(function (result) {
                if (result.ok) {
                    $.confirm({
                        title: 'สำเร็จ',
                        content: 'เข้าสู่ระบบสำเร็จ กำลังไปหน้า Dashboard',
                        type: 'green',
                        theme: 'modern',
                        buttons: {
                            ok: {
                                text: 'ตกลง',
                                btnClass: 'btn-green',
                                action: function () {
                                    window.location.href = '/dashboard.php';
                                }
                            }
                        }
                    });
                    return;
                }

                $.alert({
                    title: 'เข้าสู่ระบบไม่สำเร็จ',
                    content: result.message || 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',
                    type: 'red',
                    theme: 'modern'
                });
            }).fail(function (xhr) {
                let msg = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                $.alert({
                    title: 'เกิดข้อผิดพลาด',
                    content: msg,
                    type: 'orange',
                    theme: 'modern'
                });
            }).always(function () {
                btn.prop('disabled', false).text('เข้าสู่ระบบ');
            });
        });
    </script>
</body>
</html>
