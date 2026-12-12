<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hospital Equipment Management | Login</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #f4f8fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .main-container {
            width: 100%;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 45% 55%;
            background: white;
        }

        /* LEFT LOGIN SECTION */

        .login-section {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 65px 12%;
            background: #ffffff;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 65px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: #e3f6f4;
            color: #119b91;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
        }

        .brand-name {
            font-size: 21px;
            font-weight: 700;
            color: #173b50;
        }

        .brand-name span {
            display: block;
            font-size: 11px;
            color: #83949c;
            font-weight: 500;
            letter-spacing: 1px;
        }

        .login-content {
            width: 100%;
            max-width: 430px;
            margin: auto;
        }

        .welcome-text {
            color: #119b91;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 12px;
        }

        h1 {
            font-size: 34px;
            color: #173b50;
            margin-bottom: 12px;
        }

        .description {
            color: #82919a;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 38px;
        }

        .form-group {
            margin-bottom: 23px;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #344e5c;
            margin-bottom: 10px;
        }

        .input-box {
            position: relative;
        }

        input {
            width: 100%;
            padding: 15px 16px;
            border: 1px solid #dce5e9;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
            color: #344e5c;
            background: #fbfdfd;
            transition: 0.3s;
        }

        input:focus {
            border-color: #119b91;
            background: white;
            box-shadow: 0 0 0 3px rgba(17, 155, 145, 0.10);
        }

        input::placeholder {
            color: #a9b5bb;
        }

        .login-button {
            width: 100%;
            padding: 16px;
            background: #119b91;
            color: white;
            border: none;
            border-radius: 9px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 8px;
        }

        .login-button:hover {
            background: #087d76;
            transform: translateY(-2px);
        }

        .footer {
            margin-top: 55px;
            color: #9ba8ae;
            font-size: 12px;
            text-align: center;
        }

        /* RIGHT MEDICAL SECTION */

        .visual-section {
            position: relative;
            overflow: hidden;
            background: linear-gradient(145deg, #0d5367, #087e82, #16a99b);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px;
            color: white;
        }

        .circle {
            position: absolute;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 50%;
        }

        .circle-one {
            width: 500px;
            height: 500px;
            top: -180px;
            right: -160px;
        }

        .circle-two {
            width: 350px;
            height: 350px;
            bottom: -120px;
            left: -100px;
        }

        .visual-content {
            position: relative;
            z-index: 2;
            max-width: 560px;
            text-align: center;
        }

        .medical-icon {
            font-size: 100px;
            margin-bottom: 30px;
        }

        .visual-content h2 {
            font-size: 34px;
            line-height: 1.3;
            margin-bottom: 18px;
        }

        .visual-content p {
            font-size: 15px;
            line-height: 1.9;
            color: rgba(255, 255, 255, 0.82);
            max-width: 460px;
            margin: auto;
        }

        .feature-card {
            margin-top: 45px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            text-align: left;
        }

        .feature {
            padding: 20px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            backdrop-filter: blur(8px);
        }

        .feature strong {
            display: block;
            font-size: 14px;
            margin-bottom: 7px;
        }

        .feature span {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.75);
        }

        .copyright {
            position: absolute;
            bottom: 25px;
            color: rgba(255, 255, 255, 0.65);
            font-size: 11px;
        }

        /* MOBILE RESPONSIVE DESIGN */

        @media (max-width: 900px) {

            .main-container {
                grid-template-columns: 1fr;
            }

            .login-section {
                padding: 40px 8%;
                min-height: 100vh;
            }

            .brand {
                margin-bottom: 50px;
            }

            .visual-section {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="main-container">

        <!-- LEFT SIDE: LOGIN FORM -->

        <section class="login-section">

            <div class="brand">

                <div class="brand-icon">✚</div>

                <div class="brand-name">
                    MEDCARE
                    <span>HOSPITAL MANAGEMENT SYSTEM</span>
                </div>

            </div>

            <div class="login-content">

                <p class="welcome-text">WELCOME BACK</p>

                <h1>Sign In</h1>

                <p class="description">
                    Access your hospital equipment maintenance
                    and calibration management dashboard.
                </p>

                <form action="auth/login_process.php" method="POST">

                    <div class="form-group">

                        <label for="username">Username</label>

                        <div class="input-box">

                            <input
                                type="text"
                                id="username"
                                name="username"
                                placeholder="Enter your username"
                                required>

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="password">Password</label>

                        <div class="input-box">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                required>

                        </div>

                    </div>

                    <button type="submit" class="login-button">
                        Sign In to Dashboard →
                    </button>

                </form>

            </div>

            <div class="footer">
                © 2026 MedCare Hospital. All rights reserved.
            </div>

        </section>


        <!-- RIGHT SIDE: MEDICAL INFORMATION -->

        <section class="visual-section">

            <div class="circle circle-one"></div>

            <div class="circle circle-two"></div>

            <div class="visual-content">

                <div class="medical-icon">🏥</div>

                <h2>
                    Smarter Healthcare.<br>
                    Better Equipment Care.
                </h2>

                <p>
                    Manage medical equipment, schedule preventive
                    maintenance, track calibration activities and
                    ensure reliable hospital operations in one place.
                </p>

                <div class="feature-card">

                    <div class="feature">
                        <strong>⚙ Equipment Management</strong>
                        <span>Monitor hospital equipment records.</span>
                    </div>

                    <div class="feature">
                        <strong>🛠 Maintenance Tracking</strong>
                        <span>Manage maintenance schedules.</span>
                    </div>

                    <div class="feature">
                        <strong>📋 Calibration Records</strong>
                        <span>Track calibration and due dates.</span>
                    </div>

                    <div class="feature">
                        <strong>🔔 Service Alerts</strong>
                        <span>Stay informed about upcoming tasks.</span>
                    </div>

                </div>

            </div>

            <div class="copyright">
                Hospital Medical Equipment Maintenance System
            </div>

        </section>

    </div>

</body>

</html>