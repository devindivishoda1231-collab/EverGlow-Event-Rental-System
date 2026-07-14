<?php
session_start();
include 'db_connect.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['user_name'] : 'Guest';
$user_email = $is_logged_in ? ($_SESSION['user_email'] ?? '') : '';

// Get total designs count
$designs_count = 0;
$q_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM designs");
if ($q_count) {
    $designs_count = mysqli_fetch_assoc($q_count)['total'];
}

// Get some designs for demo
$designs_sample = [];
$q_designs = mysqli_query($conn, "SELECT title, price FROM designs LIMIT 3");
if ($q_designs) {
    while($row = mysqli_fetch_assoc($q_designs)) {
        $designs_sample[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EverGlow AI Assistant | Your Wedding Planning Partner</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ============================================================
           RESET & VARIABLES
           ============================================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #1a2035;
            --primary-light: #2a3050;
            --accent: #6c5ce7;
            --accent-light: #a29bfe;
            --accent-dark: #5a4bd1;
            --gold: #f9ca24;
            --gold-dark: #f0932b;
            --bg: #f0f2f5;
            --card-bg: #ffffff;
            --text-dark: #2c3e50;
            --text-gray: #7f8c8d;
            --text-light: #bdc3c7;
            --shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 12px 50px rgba(0, 0, 0, 0.15);
            --radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --success: #2ecc71;
            --danger: #e74c3c;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(108, 92, 231, 0.04) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(249, 202, 36, 0.04) 0%, transparent 50%);
        }

        /* ============================================================
           TOP NAVIGATION
           ============================================================ */
        .top-nav {
            background: var(--primary);
            padding: 12px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid rgba(108, 92, 231, 0.2);
            flex-shrink: 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .top-nav .brand {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }

        .top-nav .brand span {
            color: var(--gold);
        }

        .top-nav .nav-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .top-nav .nav-actions .user-info {
            color: rgba(255, 255, 255, 0.7);
            font-size: 13px;
        }

        .top-nav .nav-actions .user-info i {
            color: var(--gold);
            margin-right: 6px;
        }

        .top-nav .nav-actions .btn-back {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 8px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .top-nav .nav-actions .btn-back:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        /* ============================================================
           CHAT CONTAINER
           ============================================================ */
        .chat-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px 40px;
            min-height: calc(100vh - 70px);
        }

        .chat-container {
            width: 100%;
            max-width: 1000px;
            height: 85vh;
            max-height: 800px;
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow-hover);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid rgba(108, 92, 231, 0.06);
            animation: slideUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
        }

        .chat-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--gold), var(--accent));
            background-size: 200% 100%;
            animation: gradientMove 3s ease-in-out infinite;
            z-index: 10;
        }

        @keyframes gradientMove {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* ============================================================
           CHAT HEADER
           ============================================================ */
        .chat-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            padding: 18px 28px;
            display: flex;
            align-items: center;
            gap: 16px;
            flex-shrink: 0;
        }

        .chat-header .avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            box-shadow: 0 4px 20px rgba(108, 92, 231, 0.3);
            position: relative;
        }

        .chat-header .avatar .status-dot {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 14px;
            height: 14px;
            background: var(--success);
            border-radius: 50%;
            border: 2px solid var(--primary);
            animation: pulseDot 2s ease-in-out infinite;
        }

        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.2); opacity: 0.7; }
        }

        .chat-header .info {
            flex: 1;
        }

        .chat-header .info h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            color: white;
            font-weight: 700;
            margin: 0;
            letter-spacing: 0.5px;
        }

        .chat-header .info h2 span {
            color: var(--gold);
        }

        .chat-header .info .status-text {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.5);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chat-header .info .status-text i {
            color: var(--success);
            font-size: 8px;
        }

        .chat-header .info .status-text .user-name {
            color: rgba(255, 255, 255, 0.7);
        }

        .chat-header .chat-stats {
            display: flex;
            gap: 20px;
            margin-right: 10px;
        }

        .chat-header .chat-stats .stat-item {
            text-align: center;
        }

        .chat-header .chat-stats .stat-item .number {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: var(--gold);
        }

        .chat-header .chat-stats .stat-item .label {
            font-size: 9px;
            color: rgba(255, 255, 255, 0.4);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: block;
        }

        .chat-header .actions button {
            background: rgba(255, 255, 255, 0.06);
            border: none;
            color: rgba(255, 255, 255, 0.4);
            width: 38px;
            height: 38px;
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 15px;
        }

        .chat-header .actions button:hover {
            background: rgba(255, 255, 255, 0.12);
            color: white;
            transform: scale(1.05);
        }

        /* ============================================================
           CHAT BODY
           ============================================================ */
        .chat-body {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        .chat-messages-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .chat-messages {
            flex: 1;
            padding: 20px 24px;
            overflow-y: auto;
            background: var(--bg);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .chat-messages::-webkit-scrollbar {
            width: 4px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: rgba(108, 92, 231, 0.25);
            border-radius: 4px;
        }

        /* ============================================================
           MESSAGES
           ============================================================ */
        .chat-messages .message {
            animation: messageIn 0.4s ease;
            display: flex;
            flex-direction: column;
            margin-bottom: 4px;
        }

        @keyframes messageIn {
            from {
                opacity: 0;
                transform: translateY(12px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .chat-messages .message.bot {
            align-items: flex-start;
        }

        .chat-messages .message.user {
            align-items: flex-end;
        }

        .chat-messages .message .bubble {
            max-width: 80%;
            padding: 12px 18px;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1.7;
            word-wrap: break-word;
            position: relative;
        }

        .chat-messages .message.bot .bubble {
            background: var(--card-bg);
            color: var(--text-dark);
            border: 1px solid rgba(108, 92, 231, 0.06);
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        }

        .chat-messages .message.user .bubble {
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: white;
            border-bottom-right-radius: 4px;
            box-shadow: 0 4px 20px rgba(108, 92, 231, 0.2);
        }

        .chat-messages .message .bubble img {
            max-width: 200px;
            border-radius: 8px;
            margin-top: 4px;
        }

        .chat-messages .message .time {
            font-size: 10px;
            color: var(--text-light);
            margin-top: 4px;
            padding: 0 4px;
        }

        .chat-messages .message.user .time {
            color: rgba(108, 92, 231, 0.4);
        }

        /* ============================================================
           TYPING INDICATOR
           ============================================================ */
        .typing-indicator {
            display: none;
            align-items: center;
            gap: 8px;
            padding: 8px 0 4px;
        }

        .typing-indicator.show {
            display: flex;
        }

        .typing-indicator .dots {
            display: flex;
            gap: 4px;
            background: var(--card-bg);
            padding: 10px 16px;
            border-radius: 12px;
            border: 1px solid rgba(108, 92, 231, 0.06);
            border-bottom-left-radius: 4px;
        }

        .typing-indicator .dots span {
            width: 8px;
            height: 8px;
            background: var(--accent);
            border-radius: 50%;
            animation: typingBounce 1.4s ease-in-out infinite;
            opacity: 0.4;
        }

        .typing-indicator .dots span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-indicator .dots span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typingBounce {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
            30% { transform: translateY(-8px); opacity: 1; }
        }

        /* ============================================================
           SIZE RESULT CARD
           ============================================================ */
        .size-result-card {
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.04), rgba(108, 92, 231, 0.02));
            border: 1px solid rgba(108, 92, 231, 0.1);
            border-radius: 12px;
            padding: 16px 20px;
            margin: 4px 0;
            width: 100%;
        }

        .size-result-card .size-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .size-result-card .size-header .size-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }

        .size-result-card .size-header .size-label {
            font-size: 11px;
            color: var(--text-gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .size-result-card .size-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--accent);
            font-family: 'Playfair Display', serif;
            margin: 4px 0;
        }

        .size-result-card .size-suggestion {
            font-size: 13px;
            color: var(--text-gray);
            margin-top: 4px;
            line-height: 1.5;
        }

        .size-result-card .size-suggestion i {
            color: var(--gold);
            margin-right: 4px;
        }

        /* ============================================================
           QUICK BUTTONS
           ============================================================ */
        .quick-buttons {
            padding: 10px 24px 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            background: var(--card-bg);
            border-top: 1px solid rgba(0, 0, 0, 0.04);
            flex-shrink: 0;
        }

        .quick-btn {
            background: var(--bg);
            border: 1px solid rgba(108, 92, 231, 0.06);
            padding: 7px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-dark);
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .quick-btn:hover {
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(108, 92, 231, 0.2);
            border-color: transparent;
        }

        .quick-btn .icon {
            font-size: 14px;
        }

        /* ============================================================
           INPUT AREA
           ============================================================ */
        .input-area {
            padding: 12px 24px 16px;
            border-top: 1px solid rgba(0, 0, 0, 0.04);
            display: flex;
            gap: 10px;
            background: var(--card-bg);
            flex-shrink: 0;
            align-items: center;
        }

        .input-area .input-wrapper {
            flex: 1;
            position: relative;
        }

        .input-area .input-wrapper .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 14px;
        }

        .input-area input {
            width: 100%;
            padding: 12px 16px 12px 42px;
            border: 2px solid rgba(108, 92, 231, 0.08);
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            transition: var(--transition);
            background: var(--bg);
            outline: none;
            color: var(--text-dark);
        }

        .input-area input::placeholder {
            color: var(--text-light);
        }

        .input-area input:focus {
            border-color: var(--accent);
            background: var(--card-bg);
            box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.06);
        }

        .input-area .btn-icon {
            background: var(--bg);
            border: 2px solid rgba(108, 92, 231, 0.08);
            color: var(--text-gray);
            width: 46px;
            height: 46px;
            border-radius: 12px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .input-area .btn-icon:hover {
            background: rgba(108, 92, 231, 0.06);
            border-color: var(--accent);
            color: var(--accent);
            transform: scale(1.05);
        }

        .input-area .btn-icon.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
        }

        .input-area .send-btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--accent), var(--accent-light));
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .input-area .send-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 30px rgba(108, 92, 231, 0.3);
        }

        .input-area .send-btn:active {
            transform: translateY(0);
        }

        .input-area .send-btn i {
            font-size: 14px;
        }

        /* ============================================================
           SIDEBAR
           ============================================================ */
        .chat-sidebar {
            width: 260px;
            background: var(--card-bg);
            border-left: 1px solid rgba(0, 0, 0, 0.04);
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            overflow-y: auto;
            flex-shrink: 0;
        }

        .chat-sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .chat-sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-sidebar::-webkit-scrollbar-thumb {
            background: rgba(108, 92, 231, 0.2);
            border-radius: 4px;
        }

        .chat-sidebar .sidebar-title {
            font-size: 11px;
            text-transform: uppercase;
            color: var(--text-gray);
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .chat-sidebar .sidebar-item {
            padding: 12px 14px;
            background: var(--bg);
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid transparent;
        }

        .chat-sidebar .sidebar-item:hover {
            background: rgba(108, 92, 231, 0.04);
            border-color: rgba(108, 92, 231, 0.1);
            transform: translateX(4px);
        }

        .chat-sidebar .sidebar-item .icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, rgba(108, 92, 231, 0.1), rgba(108, 92, 231, 0.04));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: var(--accent);
            flex-shrink: 0;
        }

        .chat-sidebar .sidebar-item .content {
            flex: 1;
        }

        .chat-sidebar .sidebar-item .content .title {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-dark);
        }

        .chat-sidebar .sidebar-item .content .desc {
            font-size: 11px;
            color: var(--text-gray);
        }

        .chat-sidebar .sidebar-item .badge {
            background: var(--gold);
            color: var(--primary);
            font-size: 9px;
            font-weight: 700;
            padding: 1px 8px;
            border-radius: 10px;
        }

        .quick-tips {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid rgba(0, 0, 0, 0.04);
        }

        .quick-tips .tip {
            font-size: 12px;
            color: var(--text-gray);
            padding: 4px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .quick-tips .tip i {
            color: var(--gold);
            font-size: 10px;
        }

        /* ============================================================
           NOTIFICATION TOAST
           ============================================================ */
        .toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .toast {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 14px 20px;
            box-shadow: var(--shadow-hover);
            border-left: 4px solid var(--accent);
            animation: slideIn 0.3s ease;
            max-width: 350px;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .toast .toast-icon {
            font-size: 20px;
            flex-shrink: 0;
        }

        .toast .toast-content .toast-title {
            font-weight: 600;
            font-size: 14px;
            color: var(--text-dark);
        }

        .toast .toast-content .toast-message {
            font-size: 13px;
            color: var(--text-gray);
        }

        .toast .toast-close {
            background: none;
            border: none;
            color: var(--text-light);
            cursor: pointer;
            font-size: 16px;
            flex-shrink: 0;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(100px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 992px) {
            .chat-wrapper {
                padding: 16px 20px;
            }

            .chat-container {
                max-width: 100%;
                height: 90vh;
            }

            .chat-sidebar {
                display: none;
            }

            .chat-header .chat-stats {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .top-nav {
                padding: 10px 20px;
            }

            .top-nav .brand {
                font-size: 18px;
            }

            .top-nav .nav-actions .user-info {
                font-size: 11px;
            }

            .top-nav .nav-actions .btn-back span {
                display: none;
            }

            .chat-wrapper {
                padding: 12px 12px;
            }

            .chat-container {
                height: 95vh;
                max-height: none;
                border-radius: 14px;
            }

            .chat-header {
                padding: 14px 18px;
                flex-wrap: wrap;
            }

            .chat-header .avatar {
                width: 42px;
                height: 42px;
                font-size: 18px;
                border-radius: 12px;
            }

            .chat-header .info h2 {
                font-size: 17px;
            }

            .chat-header .info .status-text {
                font-size: 11px;
            }

            .chat-messages {
                padding: 16px 18px;
            }

            .chat-messages .message .bubble {
                font-size: 13px;
                padding: 10px 14px;
                max-width: 90%;
            }

            .quick-buttons {
                padding: 8px 16px 6px;
                gap: 6px;
            }

            .quick-btn {
                font-size: 11px;
                padding: 5px 12px;
            }

            .input-area {
                padding: 10px 16px 14px;
                gap: 6px;
            }

            .input-area input {
                padding: 10px 14px 10px 38px;
                font-size: 13px;
            }

            .input-area .input-wrapper .input-icon {
                left: 12px;
                font-size: 12px;
            }

            .input-area .send-btn {
                padding: 10px 16px;
                font-size: 12px;
            }

            .input-area .send-btn span {
                display: none;
            }

            .input-area .btn-icon {
                width: 40px;
                height: 40px;
                font-size: 15px;
            }

            .toast-container {
                top: 70px;
                right: 10px;
            }

            .toast {
                max-width: 300px;
                padding: 12px 16px;
            }
        }

        @media (max-width: 480px) {
            .top-nav {
                padding: 8px 14px;
            }

            .top-nav .brand {
                font-size: 16px;
            }

            .top-nav .nav-actions .user-info {
                display: none;
            }

            .chat-wrapper {
                padding: 8px 8px;
            }

            .chat-container {
                border-radius: 12px;
                height: 98vh;
            }

            .chat-header .info .status-text .user-name {
                display: none;
            }

            .quick-btn {
                font-size: 10px;
                padding: 4px 10px;
            }

            .chat-messages .message .bubble {
                font-size: 12px;
                padding: 8px 12px;
            }

            .chat-header .actions button {
                width: 32px;
                height: 32px;
                font-size: 13px;
            }

            .toast {
                max-width: 260px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

    <!-- ============================================================
    NOTIFICATION TOAST CONTAINER
    ============================================================ -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- ============================================================
    TOP NAVIGATION
    ============================================================ -->
    <nav class="top-nav">
        <a href="index.php" class="brand">Ever<span>Glow</span></a>
        <div class="nav-actions">
            <span class="user-info">
                <i class="fas fa-user-circle"></i> 
                <?php echo htmlspecialchars($user_name); ?>
            </span>
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Home</span>
            </a>
        </div>
    </nav>

    <!-- ============================================================
    CHAT WRAPPER
    ============================================================ -->
    <div class="chat-wrapper">

        <div class="chat-container">
            
            <!-- Header -->
            <div class="chat-header">
                <div class="avatar">
                    <i class="fas fa-robot"></i>
                    <span class="status-dot"></span>
                </div>
                <div class="info">
                    <h2>Ever<span>Glow</span> AI</h2>
                    <div class="status-text">
                        <i class="fas fa-circle"></i>
                        Online
                        <span class="user-name">• <?php echo htmlspecialchars($user_name); ?></span>
                    </div>
                </div>

                <div class="chat-stats">
                    <div class="stat-item">
                        <div class="number"><?php echo $designs_count; ?></div>
                        <span class="label">Designs</span>
                    </div>
                    <div class="stat-item">
                        <div class="number">24/7</div>
                        <span class="label">Support</span>
                    </div>
                </div>

                <div class="actions">
                    <button onclick="window.location.href='index.php'" title="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <!-- Chat Body -->
            <div class="chat-body">

                <!-- Messages -->
                <div class="chat-messages-wrapper">
                    <div class="chat-messages" id="chatMessages">
                        <!-- Welcome Message -->
                        <div class="message bot">
                            <div class="bubble">
                                👋 Hello! I'm your wedding assistant. How can I help you today?
                            </div>
                            <span class="time">Just now</span>
                        </div>

                        <!-- Size Result (Hidden) -->
                        <div id="sizeResultContainer" style="display:none;">
                            <div class="message bot">
                                <div class="bubble" style="padding:0;background:transparent;border:none;box-shadow:none;">
                                    <div class="size-result-card">
                                        <div class="size-header">
                                            <div class="size-icon"><i class="fas fa-ruler"></i></div>
                                            <span class="size-label">📐 Your Recommended Size</span>
                                        </div>
                                        <div class="size-value" id="sizeDisplay">M</div>
                                        <div class="size-suggestion" id="sizeSuggestion">
                                            <i class="fas fa-check-circle"></i> Based on your height and weight
                                        </div>
                                    </div>
                                </div>
                                <span class="time">Just now</span>
                            </div>
                        </div>

                        <!-- Typing Indicator -->
                        <div class="typing-indicator" id="typingIndicator">
                            <div class="dots">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Buttons -->
                    <div class="quick-buttons">
                        <button class="quick-btn" onclick="sendQuickReply('Show latest designs')">
                            <span class="icon">👗</span> New Designs
                        </button>
                        <button class="quick-btn" onclick="sendQuickReply('Check my booking')">
                            <span class="icon">📅</span> Check Booking
                        </button>
                        <button class="quick-btn" onclick="sendQuickReply('Find my size')">
                            <span class="icon">📏</span> Find My Size
                        </button>
                        <button class="quick-btn" onclick="sendQuickReply('Where is your location?')">
                            <span class="icon">📍</span> Location
                        </button>
                        <button class="quick-btn" onclick="sendQuickReply('Pricing & packages')">
                            <span class="icon">💰</span> Pricing
                        </button>
                    </div>

                    <!-- Input Area -->
                    <div class="input-area">
                        <div class="input-wrapper">
                            <i class="fas fa-pen input-icon"></i>
                            <input type="text" id="chatInput" placeholder="Type your message..." onkeypress="if(event.key==='Enter') sendMessage()">
                        </div>
                        
                        <!-- ===== VOICE INPUT BUTTON ===== -->
                        <button class="btn-icon" id="voiceBtn" onclick="startVoiceInput()" title="Voice Input">
                            <i class="fas fa-microphone"></i>
                        </button>
                        
                        <!-- ===== IMAGE UPLOAD BUTTON ===== -->
                        <input type="file" id="imageUpload" accept="image/*" style="display:none;" onchange="uploadImage(event)">
                        <button class="btn-icon" onclick="document.getElementById('imageUpload').click()" title="Upload Image">
                            <i class="fas fa-paperclip"></i>
                        </button>
                        
                        <!-- ===== SEND BUTTON ===== -->
                        <button class="send-btn" onclick="sendMessage()">
                            <i class="fas fa-paper-plane"></i>
                            <span>Send</span>
                        </button>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="chat-sidebar">
                    <div>
                        <div class="sidebar-title">💡 Quick Help</div>
                        <div class="sidebar-item" onclick="sendQuickReply('Show latest designs')">
                            <div class="icon"><i class="fas fa-images"></i></div>
                            <div class="content">
                                <div class="title">Browse Designs</div>
                                <div class="desc">View our latest collection</div>
                            </div>
                            <span class="badge">New</span>
                        </div>
                        <div class="sidebar-item" onclick="sendQuickReply('Check my booking')">
                            <div class="icon"><i class="fas fa-calendar-check"></i></div>
                            <div class="content">
                                <div class="title">My Bookings</div>
                                <div class="desc">Check your bookings status</div>
                            </div>
                        </div>
                        <div class="sidebar-item" onclick="sendQuickReply('Find my size')">
                            <div class="icon"><i class="fas fa-ruler-combined"></i></div>
                            <div class="content">
                                <div class="title">Find Your Size</div>
                                <div class="desc">Get your perfect fit</div>
                            </div>
                        </div>
                    </div>

                    <div class="quick-tips">
                        <div class="sidebar-title">📌 Quick Tips</div>
                        <div class="tip"><i class="fas fa-check-circle"></i> Type "size" to find your fit</div>
                        <div class="tip"><i class="fas fa-check-circle"></i> Ask about latest designs</div>
                        <div class="tip"><i class="fas fa-check-circle"></i> Check booking status anytime</div>
                        <div class="tip"><i class="fas fa-check-circle"></i> Get pricing details instantly</div>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <script>
        // ============================================================
        // CHAT FUNCTIONALITY
        // ============================================================
        const messagesContainer = document.getElementById('chatMessages');
        const chatInput = document.getElementById('chatInput');
        const typingIndicator = document.getElementById('typingIndicator');
        const sizeResultContainer = document.getElementById('sizeResultContainer');
        const voiceBtn = document.getElementById('voiceBtn');

        // ============================================================
        // SEND MESSAGE
        // ============================================================
        function sendMessage() {
            const text = chatInput.value.trim();
            if (text === '') return;

            // Add user message
            addMessage('user', text);
            chatInput.value = '';

            // Show typing indicator
            typingIndicator.classList.add('show');
            scrollToBottom();

            // Check for specific keywords
            const lowerText = text.toLowerCase();
            
            // Check for size detection
            if (lowerText.includes('size') || lowerText.includes('measure') || 
                lowerText.includes('height') || lowerText.includes('weight') ||
                lowerText.includes('find my size')) {
                setTimeout(function() {
                    typingIndicator.classList.remove('show');
                    showSizeDetection();
                }, 800);
                return;
            }

            // Send to server
            fetch('check_booking_ajax.php?msg=' + encodeURIComponent(text))
                .then(function(response) {
                    return response.text();
                })
                .then(function(data) {
                    typingIndicator.classList.remove('show');
                    addMessage('bot', data);
                })
                .catch(function(error) {
                    typingIndicator.classList.remove('show');
                    addMessage('bot', '⚠️ Sorry, I encountered an error. Please try again.');
                    console.error('Error:', error);
                });

            // Notify admin (optional)
            notifyAdmin(text);
        }

        // ============================================================
        // QUICK REPLY - HANDLES ALL BUTTONS
        // ============================================================
        function sendQuickReply(text) {
            // Show user message
            addMessage('user', text);
            
            // Show typing indicator
            typingIndicator.classList.add('show');
            scrollToBottom();

            // Handle different replies
            const lowerText = text.toLowerCase();

            setTimeout(function() {
                typingIndicator.classList.remove('show');

                // ===== LOCATION =====
                if (lowerText.includes('location') || lowerText.includes('where is your location')) {
                    addMessage('bot', 
                        '📍 <strong>Our Location</strong><br><br>' +
                        '🏢 <strong>EverGlow Wedding Studio</strong><br>' +
                        '📌 123 Galle Road, Colombo 03<br>' +
                        '📍 Western Province, Sri Lanka<br><br>' +
                        '🕐 <strong>Business Hours:</strong><br>' +
                        '• Monday - Friday: 10:00 AM - 7:00 PM<br>' +
                        '• Saturday: 10:00 AM - 6:00 PM<br>' +
                        '• Sunday: 12:00 PM - 5:00 PM<br><br>' +
                        '📞 <strong>Contact:</strong> +94 71 234 5678<br>' +
                        '📧 Email: info@everglow.lk<br><br>' +
                        '🗺️ <a href="https://maps.google.com/?q=123+Galle+Road+Colombo+03" target="_blank" style="color:#6c5ce7;text-decoration:underline;">📍 Click here for Google Maps</a>'
                    );
                    return;
                }

                // ===== PRICING & PACKAGES =====
                if (lowerText.includes('pricing') || lowerText.includes('packages') || lowerText.includes('price') || lowerText.includes('cost')) {
                    addMessage('bot', 
                        '💰 <strong>Our Wedding Packages</strong><br><br>' +
                        '🎯 <strong>Silver Package</strong> - LKR 150,000<br>' +
                        '• Bridal Makeup & Hair<br>' +
                        '• Basic Event Decor<br>' +
                        '• Photography (4 hours)<br><br>' +
                        '🌟 <strong>Gold Package</strong> - LKR 350,000<br>' +
                        '• Premium Bridal Makeup & Hair<br>' +
                        '• Full Event Decor & Flowers<br>' +
                        '• Photography (8 hours)<br>' +
                        '• Bridal Jewelry Set<br><br>' +
                        '👑 <strong>Platinum Package</strong> - LKR 550,000<br>' +
                        '• All Gold Package features<br>' +
                        '• Custom Wedding Dress<br>' +
                        '• Groom\'s Attire<br>' +
                        '• Video Coverage<br>' +
                        '• Full Event Management<br><br>' +
                        '📞 For custom quotes, contact us at +94 71 234 5678'
                    );
                    return;
                }

                // ===== NEW DESIGNS =====
                if (lowerText.includes('design') || lowerText.includes('new designs') || lowerText.includes('latest designs') || lowerText.includes('show latest designs')) {
                    let designsHtml = '👗 <strong>Our Latest Designs</strong><br><br>';
                    
                    <?php if (!empty($designs_sample)): ?>
                        <?php foreach($designs_sample as $design): ?>
                            designsHtml += '✨ <strong><?php echo addslashes($design['title']); ?></strong><br>';
                            designsHtml += '   💰 LKR <?php echo number_format($design['price'], 2); ?><br><br>';
                        <?php endforeach; ?>
                    <?php else: ?>
                        designsHtml += '✨ <strong>Modern Bridal Set</strong> - LKR 16,000.00<br>';
                        designsHtml += '✨ <strong>Classic Wedding Set</strong> - LKR 15,000.00<br>';
                        designsHtml += '✨ <strong>Floral Gold Headband</strong> - LKR 6,500.00<br><br>';
                    <?php endif; ?>
                    
                    designsHtml += '📸 <a href="gallery.php" target="_blank" style="color:#6c5ce7;text-decoration:underline;">👉 View Full Gallery</a>';
                    
                    addMessage('bot', designsHtml);
                    return;
                }

                // ===== CHECK BOOKING =====
                if (lowerText.includes('booking') || lowerText.includes('check my booking')) {
                    addMessage('bot', 
                        '📅 <strong>Booking Information</strong><br><br>' +
                        'To check your booking status, please provide:<br><br>' +
                        '📧 <strong>Your Email Address</strong><br>' +
                        '📞 <strong>Phone Number</strong><br><br>' +
                        'Or visit: <a href="my_bookings.php" target="_blank" style="color:#6c5ce7;text-decoration:underline;">My Bookings</a><br><br>' +
                        'You can also contact us directly at +94 71 234 5678 for immediate assistance.'
                    );
                    return;
                }

                // ===== FIND MY SIZE =====
                if (lowerText.includes('find my size')) {
                    showSizeDetection();
                    return;
                }

                // Default - send to server
                fetch('check_booking_ajax.php?msg=' + encodeURIComponent(text))
                    .then(function(response) {
                        return response.text();
                    })
                    .then(function(data) {
                        addMessage('bot', data);
                    })
                    .catch(function(error) {
                        addMessage('bot', '⚠️ Sorry, I encountered an error. Please try again.');
                        console.error('Error:', error);
                    });

            }, 800);
        }

        // ============================================================
        // ADD MESSAGE
        // ============================================================
        function addMessage(type, text) {
            var messageDiv = document.createElement('div');
            messageDiv.className = 'message ' + type;

            var bubble = document.createElement('div');
            bubble.className = 'bubble';
            
            // Convert **text** to bold and handle line breaks
            var formattedText = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
            formattedText = formattedText.replace(/\n/g, '<br>');
            bubble.innerHTML = formattedText;

            var time = document.createElement('span');
            time.className = 'time';
            time.textContent = getCurrentTime();

            messageDiv.appendChild(bubble);
            messageDiv.appendChild(time);
            messagesContainer.appendChild(messageDiv);

            // Hide size result if showing
            sizeResultContainer.style.display = 'none';

            scrollToBottom();
        }

        // ============================================================
        // SHOW SIZE DETECTION
        // ============================================================
        function showSizeDetection() {
            var height = prompt("📏 Please enter your height (in cm):", "165");
            
            if (height === null) {
                addMessage('bot', 'No problem! You can always ask me about sizes later. 😊');
                return;
            }

            var weight = prompt("⚖️ Please enter your weight (in kg):", "60");

            if (weight === null) {
                addMessage('bot', 'No problem! You can always ask me about sizes later. 😊');
                return;
            }

            var h = parseFloat(height);
            var w = parseFloat(weight);

            if (!isNaN(h) && !isNaN(w) && h > 0 && w > 0) {
                var result = calculateSize(h, w);
                
                document.getElementById('sizeDisplay').textContent = result.size;
                document.getElementById('sizeSuggestion').innerHTML = 
                    '<i class="fas fa-check-circle"></i> ' + result.suggestion;
                
                sizeResultContainer.style.display = 'block';
                scrollToBottom();

                setTimeout(function() {
                    addMessage('bot', '📐 Based on your height (' + h + 'cm) and weight (' + w + 'kg), your recommended size is **' + result.size + '**. ' + result.suggestion);
                }, 500);
            } else {
                addMessage('bot', '⚠️ Please enter valid numbers for height and weight.');
            }
        }

        // ============================================================
        // CALCULATE SIZE
        // ============================================================
        function calculateSize(height, weight) {
            var heightM = height / 100;
            var bmi = weight / (heightM * heightM);
            
            var size = 'M';
            var suggestion = '';

            if (height < 155) {
                if (bmi < 18.5) { size = 'XS'; suggestion = 'Petite collection recommended.'; } 
                else if (bmi < 25) { size = 'S'; suggestion = 'Standard S size fits well.'; } 
                else { size = 'M'; suggestion = 'M size for comfortable fit.'; }
            } else if (height < 165) {
                if (bmi < 18.5) { size = 'S'; suggestion = 'S size perfect fit.'; } 
                else if (bmi < 25) { size = 'M'; suggestion = 'M size recommended.'; } 
                else { size = 'L'; suggestion = 'L size more comfortable.'; }
            } else if (height < 175) {
                if (bmi < 18.5) { size = 'M'; suggestion = 'M size works well.'; } 
                else if (bmi < 25) { size = 'L'; suggestion = 'L size recommended.'; } 
                else { size = 'XL'; suggestion = 'XL size best fit.'; }
            } else {
                if (bmi < 18.5) { size = 'L'; suggestion = 'L size for slim build.'; } 
                else if (bmi < 25) { size = 'XL'; suggestion = 'XL size for height.'; } 
                else { size = 'XXL'; suggestion = 'XXL for comfort.'; }
            }

            if (bmi < 18.5) {
                suggestion += ' ✨ Slim-fit collection recommended.';
            } else if (bmi >= 25 && bmi < 30) {
                suggestion += ' ✨ Regular fit offers great comfort.';
            } else if (bmi >= 30) {
                suggestion += ' ✨ Plus-size collection for elegance.';
            } else {
                suggestion += ' ✨ Standard collection looks great!';
            }

            return { size: size, suggestion: suggestion };
        }

        // ============================================================
        // VOICE INPUT (Speech-to-Text)
        // ============================================================
        let isListening = false;

        function startVoiceInput() {
            if ('webkitSpeechRecognition' in window) {
                const recognition = new webkitSpeechRecognition();
                recognition.lang = 'en-US';
                recognition.continuous = false;
                recognition.interimResults = true;

                recognition.onstart = function() {
                    isListening = true;
                    voiceBtn.classList.add('active');
                    voiceBtn.innerHTML = '<i class="fas fa-microphone-slash"></i>';
                    showToast('🎤', 'Listening...', 'Speak now');
                };

                recognition.onresult = function(event) {
                    let transcript = '';
                    for (let i = event.resultIndex; i < event.results.length; i++) {
                        transcript += event.results[i][0].transcript;
                    }
                    chatInput.value = transcript;
                    
                    if (event.results[event.results.length - 1].isFinal) {
                        setTimeout(function() {
                            sendMessage();
                        }, 500);
                    }
                };

                recognition.onerror = function(event) {
                    voiceBtn.classList.remove('active');
                    voiceBtn.innerHTML = '<i class="fas fa-microphone"></i>';
                    showToast('⚠️', 'Voice Error', event.error);
                };

                recognition.onend = function() {
                    isListening = false;
                    voiceBtn.classList.remove('active');
                    voiceBtn.innerHTML = '<i class="fas fa-microphone"></i>';
                };

                recognition.start();
            } else {
                showToast('⚠️', 'Not Supported', 'Voice input is not supported in this browser');
            }
        }

        // ============================================================
        // IMAGE UPLOAD IN CHAT
        // ============================================================
        function uploadImage(event) {
            const file = event.target.files[0];
            if (file) {
                // Show image in chat immediately
                const reader = new FileReader();
                reader.onload = function(e) {
                    addMessage('user', '📷 <img src="' + e.target.result + '" alt="Uploaded Image">');
                };
                reader.readAsDataURL(file);
                
                // Upload to server
                const formData = new FormData();
                formData.append('image', file);
                
                fetch('upload_chat_image.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('✅', 'Image Uploaded', 'Image uploaded successfully!');
                    }
                })
                .catch(error => {
                    console.error('Error uploading image:', error);
                });
                
                // Reset file input
                event.target.value = '';
            }
        }

        
        // NOTIFICATION SYSTEM
        
        function showToast(icon, title, message) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `
                <div class="toast-icon">${icon}</div>
                <div class="toast-content">
                    <div class="toast-title">${title}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">×</button>
            `;
            container.appendChild(toast);
            
            setTimeout(function() {
                if (toast.parentElement) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(100px)';
                    setTimeout(function() {
                        toast.remove();
                    }, 300);
                }
            }, 5000);
        }

        // Request notification permission
        if ('Notification' in window) {
            Notification.requestPermission();
        }

        
        // ADMIN NOTIFICATION
        
        function notifyAdmin(userMessage) {
            <?php if ($is_logged_in): ?>
            fetch('notify_admin.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user: '<?php echo addslashes($user_name); ?>',
                    message: userMessage
                })
            })
            .catch(error => console.error('Error notifying admin:', error));
            <?php endif; ?>
        }

       
        // GET CURRENT TIME
        
        function getCurrentTime() {
            var now = new Date();
            var hours = now.getHours();
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            return hours + ':' + minutes + ' ' + ampm;
        }

       
        // SCROLL TO BOTTOM
       
        function scrollToBottom() {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        
        // KEYBOARD SHORTCUTS
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.location.href = 'index.php';
            }
            
            // Ctrl + Enter to send
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                sendMessage();
            }
            
            // Ctrl + V for voice input
            if (e.ctrlKey && e.key === 'v') {
                e.preventDefault();
                startVoiceInput();
            }
        });

        // ============================================================
        // INITIAL SCROLL
        // ============================================================
        scrollToBottom();

        // Show welcome toast
        setTimeout(function() {
            showToast('👋', 'Welcome!', 'How can I help you with your wedding planning?');
        }, 1000);
    </script>

</body>
</html>