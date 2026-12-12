<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap');
        *{
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins';
        }
        .box{
            margin: auto;
            display: flex;
            flex-direction: column;
            gap: 30px;
            padding: 16px;
            justify-content: center;
            align-items: center;
            background-color: rgb(14, 18, 22);
            color: whitesmoke;
            height: 100vh;
        }
        .btn{
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 7px;
            cursor: pointer;
            background-color: rgb(0, 110, 255);
            color: white;
            font-weight: 700;
            font-size: 20px;
        }
        .otp-box{
            background-color: rgb(35, 40, 43);
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 20px;
        }
        .font{
            font-size: 60px;
        }
    </style>
</head>
<body>
    <div class="box">
        <h1 class="font">
            HOTEL OUYY
        </h1>
        <h2>Verify your email</h2>
        <div class="otp-box">
            <p>Here is your OTP code</p>
            <h1>{{ $otp }}</h1>
        </div>
        <p>Click the link below to verify your email:</p>
        <p><a href="{{ $verifyUrl }}" class='btn'>Verify</a></p>
        <p>If you did not request this, you can ignore this email.</p>

    </div>
    
</body>
</html>