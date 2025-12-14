<?php

session_start();

define('BMI_UNDERWEIGHT_END', 18.5);
define('BMI_NORMAL_END', 23);
define('BMI_OVERWEIGHT_END', 25);

if (!isset($_SESSION['bmi_history'])) {
    $_SESSION['bmi_history'] = [];
}


$result_message = '';
$bmi_value = null; 
$height_cm = '';
$weight_kg = '';
$age = '';
$gender = '';
$status_class = ''; 
$status_color = ''; 


// 기록 삭제 기능 처리

if (isset($_POST['clear_history'])) {
    unset($_SESSION['bmi_history']);
    $_SESSION['bmi_history'] = []; 
    $result_message = "<p class='success'>✅ 계산 기록이 모두 삭제되었습니다.</p>";
}


//  BMR 계산

function calculate_bmr($height, $weight, $age, $gender) {
    if ($gender === 'M') {
        // 남성: BMR = (10 * W) + (6.25 * H) - (5 * A) + 5
        return (10 * $weight) + (6.25 * $height) - (5 * $age) + 5;
    } elseif ($gender === 'F') {
        // 여성: BMR = (10 * W) + (6.25 * H) - (5 * A) - 161
        return (10 * $weight) + (6.25 * $height) - (5 * $age) - 161;
    }
    return 0;
}


//  폼 데이터 처리 및 계산 로직 

if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['clear_history'])) {
    
    // 필수 입력값 받기
    $height_cm = $_POST['height'] ?? '';
    $weight_kg = $_POST['weight'] ?? '';
    $age = $_POST['age'] ?? '';
    $gender = $_POST['gender'] ?? '';

    // 유효성 검사
    if (!is_numeric($height_cm) || $height_cm <= 0 ||
        !is_numeric($weight_kg) || $weight_kg <= 0 ||
        !is_numeric($age) || $age < 1 ||
        !in_array($gender, ['M', 'F'])) {
        
        $result_message = "<p class='error'>키, 몸무게, 나이 모두 유효한 양수 숫자로 입력하고 성별을 선택해주세요.</p>";
    } else {
        // BMI 계산
        $height_m = $height_cm / 100;
        $bmi_value = $weight_kg / ($height_m * $height_m);
        $bmi_value_formatted = number_format($bmi_value, 2);
        
        //  BMR/TDEE 계산
        $bmr_value = calculate_bmr((float)$height_cm, (float)$weight_kg, (int)$age, $gender);
        $bmr_value_formatted = number_format($bmr_value, 0); 
        $tdee_value = $bmr_value * 1.375; 
        $tdee_formatted = number_format($tdee_value, 0);
        
        $status = '';
        $recommendation = '';
        $diet_recommendation = '';
        $goal_calorie = 0;

        
        if ($bmi_value < BMI_UNDERWEIGHT_END) {
            $status = '저체중';
            $status_class = 'status-underweight';
            $status_color = '#f39c12'; 
            $goal_calorie = $tdee_value + 500; 
            
            $recommendation = "
                <h4>💪 저체중 맞춤 운동 가이드</h4>
                <ul>
                    <li>🎯 목표: <span style='color: {$status_color};'>건강한 체중 증량과 근육량 확보</span></li>
                    <li>💡 핵심: <span style='color: {$status_color};'>충분한 영양 섭취와 휴식</span>이 필수입니다.</li>
                </ul>
            ";
            $diet_recommendation = "
                <h4>🍚 저체중 식단 가이드</h4>
                <ul>
                    <li>🥗 영양 목표: 탄수화물 55%, 단백질 <span style='color: {$status_color};'>25% 이상</span>, 지방 20%.</li>
                    <li>🍽️ 식사 원칙: <span style='color: {$status_color};'>규칙적인 시간에 식사량 늘리기</span> (하루 4~5끼 권장).</li>
                </ul>
            ";
        } elseif ($bmi_value >= BMI_UNDERWEIGHT_END && $bmi_value < BMI_NORMAL_END) {
            $status = '정상 체중';
            $status_class = 'status-normal';
            $status_color = '#2ecc71'; 
            $goal_calorie = $tdee_value; 
            
            $recommendation = "
                <h4>✨ 정상 체중 유지 및 강화 가이드</h4>
                <ul>
                    <li>🎯 목표: <span style='color: {$status_color};'>현재 건강 상태 유지 및 체력 향상</span></li>
                    <li>💡 핵심: <span style='color: {$status_color};'>근력과 유산소의 균형</span>을 유지하세요.</li>
                </ul>
            ";
            $diet_recommendation = "
                <h4>🍚 정상 체중 식단 가이드</h4>
                <ul>
                    <li>🥗 영양 목표: 탄수화물 50~55%, 단백질 15~20%, 지방 20~25%.</li>
                    <li>🍽️ 식사 원칙: <span style='color: {$status_color};'>균형 잡힌 세 끼</span>를 기본으로 하되, 통곡물과 채소 위주로 섭취.</li>
                </ul>
            ";
        } elseif ($bmi_value >= BMI_NORMAL_END && $bmi_value < BMI_OVERWEIGHT_END) {
            $status = '과체중';
            $status_class = 'status-overweight';
            $status_color = '#f1c40f'; 
            $goal_calorie = $tdee_value - 500; 
            
            $recommendation = "
                <h4>🏃 과체중 맞춤 체중 감량 가이드</h4>
                <ul>
                    <li>🎯 목표: <span style='color: {$status_color};'>체지방 감소와 심폐 지구력 향상</span></li>
                    <li>⚠️ 주의: 무릎 관절에 부담이 적은 <span style='color: {$status_color};'>자전거</span>나 <span style='color: {$status_color};'>수영</span>을 추천합니다.</li>
                </ul>
            ";
            $diet_recommendation = "
                <h4>🍚 과체중 식단 가이드</h4>
                <ul>
                    <li>🥗 영양 목표: 탄수화물 45~50%, 단백질 25%, 지방 25~30%.</li>
                    <li>🍽️ 식사 원칙: <span style='color: {$status_color};'>총 섭취 칼로리 줄이기</span>와 탄수화물 섭취량 조절이 핵심.</li>
                </ul>
            ";
        } else { // 비만
            $status = '비만';
            $status_class = 'status-obese';
            $status_color = '#e74c3c'; 
            $goal_calorie = $tdee_value - 750; 
            
            $recommendation = "
                <h4>🏊 비만 맞춤 건강 증진 가이드</h4>
                <ul>
                    <li>🎯 목표: 관절 보호 및 건강한 체중 감량</li>
                    <li>💡 핵심: <span style='color: {$status_color};'>무리하지 않고, 운동 시간을 점진적으로 늘리는 것</span>이 중요합니다.</li>
                </ul>
            ";
            $diet_recommendation = "
                <h4>🍚 비만 식단 가이드</h4>
                <ul>
                    <li>🥗 영양 목표: 탄수화물 40~45%, 단백질 30%, 지방 25%.</li>
                    <li>🍽️ 식사 원칙: <span style='color: {$status_color};'>지속 가능한 건강 식단</span>을 선택하고 충분한 채소와 수분을 섭취.</li>
                </ul>
            ";
        }

        //  기록 저장
        $new_history = [
            'time' => date('Y-m-d H:i:s'), 
            'bmi' => $bmi_value_formatted,
            'bmr' => $bmr_value_formatted,
            'goal_kcal' => number_format($goal_calorie, 0),
            'status' => $status
        ];
        array_unshift($_SESSION['bmi_history'], $new_history);

        
        $result_message = "
            <div class='result-box {$status_class}'>
                <p>입력하신 정보로 계산한 결과입니다.</p>
                <h2>당신의 BMI는 <strong>{$bmi_value_formatted}</strong>이며, 이는 <span style='color: {$status_color};'>{$status}</span>에 해당합니다.</h2>
                
                <div class='calorie-summary'>
                    <h3>🎯 맞춤 칼로리 분석 결과</h3>
                    <p>🔥 **기초 대사량 (BMR):** **{$bmr_value_formatted} kcal** (생존에 필요한 최소 칼로리)</p>
                    <p>🏃 **일일 소비 칼로리 (TDEE):** **{$tdee_formatted} kcal** (활동량 포함 추정 소비량)</p>
                    <hr style='border-top: 1px dashed #3498db;'>
                    <p>✅ **[{$status}]을 위한 일일 목표 칼로리:** <strong>" . number_format($goal_calorie, 0) . " kcal</strong></p>
                </div>
                
                <hr>
                <h3>📌 맞춤 운동 추천 가이드</h3>
                {$recommendation}
                <hr>
                <h3>🍽️ 맞춤 식단 추천 가이드</h3>
                {$diet_recommendation}
            </div>
        ";
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>BMI/BMR 계산기 및 추천 가이드 V11.0 (텍스트 색상 일치)</title>
    <style>
        /* -----------------------------------------------------------
           [CSS 스타일]
           ----------------------------------------------------------- */
        body { 
            font-family: 'Malgun Gothic', sans-serif; 
            text-align: center; 
            background-color: #f4f7f6; 
            margin: 0;
            padding: 0;
        }
        .header {
            background-color: #2c3e50; 
            color: white;
            padding: 30px 0;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .header h1 { margin: 0; font-size: 2.5em; letter-spacing: 1px; }
        .header p { margin-top: 5px; font-size: 1.1em; opacity: 0.8; }
        .container { 
            width: 700px; 
            margin: 0px auto; 
            padding: 25px; 
            background-color: white; 
            border-radius: 10px; 
            box-shadow: 0 8px 16px rgba(0,0,0,0.15); 
            text-align: left; 
        }
        
        /* 폼 스타일 */
        form {
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center; 
        }
        .input-group {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        .input-item {
            flex-basis: 48%; 
            text-align: left;
        }
        label {
            display: block;
            margin: 10px 0 5px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"], input[type="number"] { 
            width: 90%;
            padding: 12px; 
            margin: 5px 0 15px; 
            font-size: 16px; 
            border: 1px solid #ccc; 
            border-radius: 5px;
            box-sizing: border-box;
            text-align: left;
        }
        .gender-select {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 10px;
            margin-top: 10px;
        }
        .gender-select label {
            display: inline-flex;
            font-weight: normal;
            cursor: pointer;
        }
        .gender-select input[type="radio"] {
            margin-right: 5px;
        }

        button[type="submit"] { 
            background-color: #3498db; 
            color: white;
            padding: 12px 25px; 
            border: none;
            border-radius: 5px;
            font-size: 17px;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 10px;
        }
        button[type="submit"]:hover { background-color: #2980b9; }

        /* 결과 박스 기본 스타일 */
        .result-box { 
            margin-top: 0px; 
            padding: 25px; 
            border: 3px solid #ccc; 
            background-color: #ecf0f1; 
            border-radius: 8px; 
            text-align: left; 
        }
        
        /* ✨ 상태별 4단계 색상 코드 정의 (테두리 색상) */
        .result-box.status-underweight {
            border-color: #f39c12; /* 주황 */
        }
        .result-box.status-normal {
            border-color: #2ecc71; /* 녹색 */
        }
        .result-box.status-overweight {
            border-color: #f1c40f; /* 노랑 */
        }
        .result-box.status-obese {
            border-color: #e74c3c; /* 빨강 */
        }

        .result-box h2 { color: #2c3e50; }
        /* BMI 상태 텍스트 색상은 PHP에서 인라인 스타일로 동적 적용됩니다. */
        .result-box h2 span { 
            font-weight: bold; 
        } 
        
        /* 칼로리 요약 스타일 */
        .calorie-summary {
            padding: 15px;
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .calorie-summary h3 {
            color: #3498db;
            border-bottom: 2px solid #e0f2ff;
            padding-bottom: 5px;
            margin-top: 0;
        }
        .calorie-summary p strong {
            color: #e74c3c;
            font-size: 1.1em;
        }

        .result-box h4 {
            color: #34495e;
            border-bottom: 2px solid #bdc3c7;
            padding-bottom: 5px;
            margin-top: 15px;
        }
        .result-box ul { list-style: none; padding-left: 0; font-size: 15px; }
        .result-box li { margin-bottom: 8px; line-height: 1.5; }
        .error { 
            color: #c0392b; font-weight: bold; margin-top: 15px; text-align: center;
            border: 1px solid #e74c3c; padding: 10px; background-color: #fcecec; border-radius: 5px;
        }
        .success { 
            color: #27ae60; font-weight: bold; margin-top: 15px; text-align: center;
        }
        
        /* 기록 스타일 */
        .history { margin-top: 30px; }
        .history h2 { color: #2c3e50; }
        .history table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
        .history th, .history td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        .history th { background-color: #e4e6e8; color: #333; }
        
        /* 기록 삭제 버튼 폼 스타일 (중앙 정렬) */
        .clear-form { text-align: center; margin-top: 10px; }
        .clear-btn {
            background-color: #e74c3c; color: white; padding: 8px 15px;
            border: none; border-radius: 5px; cursor: pointer; transition: background-color 0.3s;
        }
        .clear-btn:hover { background-color: #c0392b; }
    </style>
</head>
<body>
    
    <div class="header">
        <h1>✨ 스마트 건강 BMI/BMR 가이드</h1>
        <p>키, 몸무게, 나이, 성별을 입력하고, 당신에게 딱 맞는 칼로리 목표와 건강 추천을 받아보세요!</p>
    </div>

    <div class="container">
        
        <?php echo $result_message; ?>

        <?php if ($bmi_value === null && $result_message == ''): ?>
            <form method="POST" action="">
                <h2>📝 필수 정보 입력</h2>
                
                <div class="input-group">
                    <div class="input-item">
                        <label for="height">키 (cm):</label>
                        <input type="number" id="height" name="height" placeholder="예: 175" required min="1"
                               value="<?php echo htmlspecialchars($height_cm); ?>">
                    </div>
                    <div class="input-item">
                        <label for="weight">몸무게 (kg):</label>
                        <input type="number" id="weight" name="weight" placeholder="예: 70" required min="1"
                               value="<?php echo htmlspecialchars($weight_kg); ?>">
                    </div>
                </div>

                <div class="input-group">
                    <div class="input-item">
                        <label for="age">나이:</label>
                        <input type="number" id="age" name="age" placeholder="예: 30" required min="1"
                               value="<?php echo htmlspecialchars($age); ?>">
                    </div>
                    <div class="input-item">
                        <label>성별:</label>
                        <div class="gender-select">
                            <label><input type="radio" name="gender" value="M" <?php if ($gender == 'M') echo 'checked'; ?>> 남성</label>
                            <label><input type="radio" name="gender" value="F" <?php if ($gender == 'F') echo 'checked'; ?>> 여성</label>
                        </div>
                    </div>
                </div>
                
                <button type="submit">BMI/BMR 계산 및 추천 받기</button>
            </form>
        <?php else: ?>
            <form method="GET" action="">
                <button type="submit">다른 값으로 다시 계산하기</button>
            </form>
        <?php endif; ?>
        
        <?php if (!empty($_SESSION['bmi_history'])): ?>
            <div class="history">
                <h2>📊 최근 계산 기록 (세션 유지)</h2>
                <table>
                    <thead>
                        <tr>
                            <th>날짜</th>
                            <th>BMI</th>
                            <th>상태</th>
                            <th>BMR (kcal)</th>
                            <th>목표 칼로리</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($_SESSION['bmi_history'] as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['time']); ?></td>
                                <td><strong><?php echo htmlspecialchars($record['bmi']); ?></strong></td>
                                <td><?php echo htmlspecialchars($record['status']); ?></td>
                                <td><?php echo htmlspecialchars($record['bmr']); ?></td>
                                <td><?php echo htmlspecialchars($record['goal_kcal']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <form method="POST" action="" class="clear-form">
                    <button type="submit" name="clear_history" class="clear-btn">기록 삭제</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <div style="height: 50px;"></div>

</body>
</html>