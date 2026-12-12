<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        *{
            padding: 0;
            box-sizing: border-box;
        }
        .box{
            margin: auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
            padding: 16px;
            justify-content: center;
            align-items: center;
            background-color: rgb(14, 18, 22);
            color: whitesmoke;
            height: 100vh;
        }
        .btn{
            padding: 7px 15px;
            text-decoration: none;
            border-radius: 7px;
            cursor: pointer;
            background-color: rgb(0, 110, 255);
            color: white;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="box">
        <h1>
            HOTEL OUYY
        </h1>
        <h2>Reset your password</h2>
        <p>Click the link below to reset your password:</p>
        <p><a href="{{ $resetUrl }}" class='btn'>Reset Password</a></p>
        <p>If you did not request this, you can ignore this email.</p>

    </div>
    
</body>
</html>