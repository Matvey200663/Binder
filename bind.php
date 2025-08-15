<?php
// Заглушка для визуального режима

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Moscow');

function dp_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dp_get_profile(): array {
    $profile = isset($_SESSION['dp_profile']) && is_array($_SESSION['dp_profile'])
        ? $_SESSION['dp_profile']
        : [];
    return [
        'jt'   => isset($profile['jt']) ? (string)$profile['jt'] : '',
        'name' => isset($profile['name']) ? (string)$profile['name'] : '',
        'email'=> isset($profile['email']) ? (string)$profile['email'] : '',
        'sign' => isset($profile['sign']) ? (string)$profile['sign'] : '',
    ];
}

function dp_save_profile(array $input): void {
    $jt   = isset($input['dp_jt']) ? trim((string)$input['dp_jt']) : '';
    $name = isset($input['dp_name']) ? trim((string)$input['dp_name']) : '';
    $email= isset($input['dp_email']) ? trim((string)$input['dp_email']) : '';
    $sign = isset($input['dp_sign']) ? trim((string)$input['dp_sign']) : '';

    $_SESSION['dp_profile'] = [
        'jt'   => $jt,
        'name' => $name,
        'email'=> $email,
        'sign' => $sign,
    ];
}

function dp_sync_profile_from_post(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dp_save'])) {
        dp_save_profile($_POST);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dp_clear'])) {
        session_destroy();
        session_start();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_form'])) {
        $formType = $_POST['clear_form'];
        if ($formType === 'acc') {
            unset($_SESSION['acc_form']);
        } elseif ($formType === 'app') {
            unset($_SESSION['app_form']);
        } elseif ($formType === 'dec') {
            unset($_SESSION['dec_form']);
        }
    }
}

// Формат дд месяц гггг года, напр.: 11 августа 2025 года
function dp_format_date_long_ru(DateTime $dt): string {
    $months = [
        'января','февраля','марта','апреля','мая','июня',
        'июля','августа','сентября','октября','ноября','декабря'
    ];
    $day = (int)$dt->format('j');
    $month = (int)$dt->format('n');
    $year = $dt->format('Y');
    return $day.' '.$months[$month - 1].' '.$year.' года';
}

// Формат дд.мм.гггг, напр.: 06.08.2025
function dp_format_date_short_ru(DateTime $dt): string {
    return $dt->format('d.m.Y');
}

function acc_get_data(): array {
    $data = isset($_SESSION['acc_form']) && is_array($_SESSION['acc_form']) ? $_SESSION['acc_form'] : [];
    $recordDate = isset($data['record_date']) && $data['record_date'] !== '' ? (string)$data['record_date'] : date('Y-m-d');
    $cameras = isset($data['cameras']) && is_array($data['cameras']) ? array_values(array_filter($data['cameras'], static function($v){ return trim((string)$v) !== ''; })) : [];
    $respondents = isset($data['respondents']) && is_array($data['respondents']) ? $data['respondents'] : [];
    if (empty($respondents)) {
        $respondents = [ [ 'fraction' => '' ] ];
    }
    return [
        'record_date' => $recordDate,
        'cameras' => $cameras,
        'respondents' => array_map(static function($r){
            $fraction = isset($r['fraction']) ? (string)$r['fraction'] : '';
            return [ 'fraction' => $fraction ];
        }, $respondents),
    ];
}

function acc_save_data(array $input): void {
    $recordDate = isset($input['acc_record_date']) ? (string)$input['acc_record_date'] : '';
    $cameras = isset($input['acc_cameras']) && is_array($input['acc_cameras']) ? $input['acc_cameras'] : [];
    $fractions = isset($input['acc_resp_fraction']) && is_array($input['acc_resp_fraction']) ? $input['acc_resp_fraction'] : [];

    $respondents = [];
    foreach ($fractions as $f) {
        $respondents[] = [ 'fraction' => trim((string)$f) ];
    }

    $_SESSION['acc_form'] = [
        'record_date' => $recordDate,
        'cameras' => array_values($cameras),
        'respondents' => $respondents,
    ];
}

function acc_sync_from_post(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acc_generate'])) {
        acc_save_data($_POST);
    }
}

function acc_generate_output(array $dpProfile, array $acc): string {
    // Dates
    $currentDateRu = dp_format_date_long_ru(new DateTime());
    $dateObj = DateTime::createFromFormat('Y-m-d', (string)$acc['record_date']);
    if (!$dateObj) { $dateObj = new DateTime(); }
    $recordDateRu = $dateObj->format('d.m.Y');

    // Build list items
    $list = '';
    $index = 1;
    foreach ($acc['respondents'] as $resp) {
        $fraction = trim((string)$resp['fraction']);
        if ($fraction === '') { $fraction = '—'; }
        $list .= "[*]Установить личность, паспортные данные и запросить личное дело и кадровые выписки в отношении сотрудника {$fraction}, именуемого в настоящем иске как ответчик №{$index}, а также оповестить о начатом досудебном разбирательстве.\n";
        $list .= "[*]Запросить запись с боди-камеры у сотрудника {$fraction}, именуемого как ответчик №{$index} за {$recordDateRu} относящиеся к задержанию истца.\n";
        $index++;
    }
    foreach ($acc['cameras'] as $cam) {
        $cam = trim((string)$cam);
        if ($cam === '') { continue; }
        $list .= "[*]Изъять записи с камер видеонаблюдения {$cam}\n";
    }
    // Suspension items
    $index = 1;
    foreach ($acc['respondents'] as $resp) {
        $fraction = trim((string)$resp['fraction']);
        if ($fraction === '') { $fraction = '—'; }
        $list .= "[*]Отстранить сотрудника {$fraction}, именуемого в исковом заявлении как ответчик №{$index}, от исполнения должностных обязанностей и наложить запрет на увольнение на время проведения судебных разбирательств.\n";
        $index++;
    }
    $list .= "[*]В случае необходимости, провести иные мероприятия в рамках полномочий для установления истины.";

    $judgeTitle = isset($dpProfile['jt']) ? trim((string)$dpProfile['jt']) : '';
    $judgeName = isset($dpProfile['name']) ? trim((string)$dpProfile['name']) : '';
    $judgeSign = isset($dpProfile['sign']) ? trim((string)$dpProfile['sign']) : '';
    if ($judgeTitle === '') { $judgeTitle = 'Окружной судья'; }
    if ($judgeName === '') { $judgeName = 'Jonaton Jordan'; }
    if ($judgeSign === '') { $judgeSign = 'J.Jordan'; }

    $output = "[TABLE]\n[TR]\n[TD]\n[CENTER][IMG width=\"300px\"]https://i.imgur.com/8aignKN.png[/IMG]\n\n[B]ОКРУЖНОЙ СУД ШТАТА САН-АНДРЕАС[/B][/CENTER]\n\n[RIGHT][B]{$currentDateRu}\n г. Лос-Сантос, Штат Сан-Андреас[/B][/RIGHT]\n\n[CENTER][B]ПОСТАНОВЛЕНИЕ\nО принятии настоящего искового заявления\n\nРассмотрев настоящее исковое заявление, суд считает возможным оставить его без движения до выяснения юридически значимых фактов.\n\n На основании вышеизложенного, поручаю Службе Маршалов штата Сан-Андреас:[/B][/CENTER]\n[B][LIST=1]\n{$list}\n[/LIST][/B][RIGHT][B]{$judgeTitle}\n{$judgeName}\nПодпись: {$judgeSign}[/B][/RIGHT][/TD]\n[/TR]\n[/TABLE]";

    return $output;
}

function app_get_data(): array {
    $data = isset($_SESSION['app_form']) && is_array($_SESSION['app_form']) ? $_SESSION['app_form'] : [];
    $hearing = isset($data['hearing']) && $data['hearing'] !== '' ? (string)$data['hearing'] : date('Y-m-d\TH:i');
    $isClosed = !empty($data['is_closed']);
    $respondents = isset($data['respondents']) && is_array($data['respondents']) ? $data['respondents'] : [];
    if (empty($respondents)) {
        $respondents = [ [ 'fraction' => '', 'name' => '', 'passport' => '' ] ];
    }
    return [
        'hearing' => $hearing,
        'is_closed' => $isClosed,
        'respondents' => array_map(static function($r){
            return [
                'fraction' => isset($r['fraction']) ? (string)$r['fraction'] : '',
                'name' => isset($r['name']) ? (string)$r['name'] : '',
                'passport' => isset($r['passport']) ? (string)$r['passport'] : '',
            ];
        }, $respondents),
    ];
}

function app_save_data(array $input): void {
    $hearing = isset($input['app_datetime']) ? (string)$input['app_datetime'] : '';
    $isClosed = isset($input['app_closed']) ? true : false;
    $fractions = isset($input['app_resp_fraction']) && is_array($input['app_resp_fraction']) ? $input['app_resp_fraction'] : [];
    $names = isset($input['app_resp_name']) && is_array($input['app_resp_name']) ? $input['app_resp_name'] : [];
    $passports = isset($input['app_resp_passport']) && is_array($input['app_resp_passport']) ? $input['app_resp_passport'] : [];

    $respondents = [];
    $max = max(count($fractions), count($names), count($passports));
    for ($i = 0; $i < $max; $i++) {
        $respondents[] = [
            'fraction' => isset($fractions[$i]) ? trim((string)$fractions[$i]) : '',
            'name' => isset($names[$i]) ? trim((string)$names[$i]) : '',
            'passport' => isset($passports[$i]) ? trim((string)$passports[$i]) : '',
        ];
    }

    $_SESSION['app_form'] = [
        'hearing' => $hearing,
        'is_closed' => $isClosed,
        'respondents' => $respondents,
    ];
}

function app_sync_from_post(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_generate'])) {
        app_save_data($_POST);
    }
}

function app_generate_output(array $dpProfile, array $app): string {
    $nowLong = dp_format_date_long_ru(new DateTime());
    $hearingObj = DateTime::createFromFormat('Y-m-d\TH:i', (string)$app['hearing']);
    if (!$hearingObj) { $hearingObj = new DateTime(); }
    $hearingRu = $hearingObj->format('d.m.Y H:i');

    $sessionType = !empty($app['is_closed']) ? 'закрытое' : 'открытое';

    $items = [];
    // 1
    $items[] = "1. Назначить {$sessionType} судебное заседание по рассмотрению настоящего искового заявления на {$hearingRu} в зале судебных заседаний мэрии г. Лос-Сантос.";

    // 2 respondents line
    $respParts = [];
    foreach ($app['respondents'] as $r) {
        $fraction = trim((string)$r['fraction']);
        $name = trim((string)$r['name']);
        $pass = trim((string)$r['passport']);
        if ($fraction === '' && $name === '' && $pass === '') { continue; }
        $piece = 'сотрудника ' . ($fraction !== '' ? $fraction.' ' : '') . ($name !== '' ? $name : '') . ($pass !== '' ? ' [№ пасс. ' . $pass . ']' : '');
        $respParts[] = trim($piece);
    }
    if (!empty($respParts)) {
        $items[] = '2. В качестве ответчиков привлечь ' . implode('; ', $respParts) . '.';
    } else {
        $items[] = '2. В качестве ответчиков привлечь сотрудника __________ [№ пасс. ______].';
    }

    // 3-5 constant
    $items[] = '3. Обязать Службу Маршаллов штата Сан-Андреас уведомить стороны о времени и месте проведения судебного заседания';
    $items[] = '4. При наличии, предоставить до начала судебного заседания пронумерованный список свидетелей, а также дополнительные доказательства по делу.';
    $items[] = '5. Признать обязательной явку на судебное заседание лиц, участвующих в деле, и вызвать их на судебное заседание для дачи объяснений. Неявка лиц, вызванных на судебное заседание, является основанием для привлечения к ответственности согласно законодательной базе штата.';

    $judgeTitle = isset($dpProfile['jt']) ? trim((string)$dpProfile['jt']) : '';
    $judgeName = isset($dpProfile['name']) ? trim((string)$dpProfile['name']) : '';
    $judgeSign = isset($dpProfile['sign']) ? trim((string)$dpProfile['sign']) : '';
    if ($judgeTitle === '') { $judgeTitle = 'Окружной судья'; }
    if ($judgeName === '') { $judgeName = 'Sergei Empaero'; }
    if ($judgeSign === '') { $judgeSign = 'sEmpaero'; }

    $body = implode("\n", $items);

    $output = "[TABLE]\n[TR]\n[TD]\n[CENTER][IMG width=\"300px\"]https://i.imgur.com/8aignKN.png[/IMG]\n\n[B]ОКРУЖНОЙ СУД ШТАТА САН-АНДРЕАС[/B][/CENTER]\n\n\n[RIGHT][B] {$nowLong}\n г. Лос-Сантос, Штат Сан-Андреас[/B][/RIGHT]\n[CENTER]\n[B]ПОСТАНОВЛЕНИЕ\n\nО назначении судебного заседания\n\nОкружной суд штата Сан-Андреас в лице {$judgeTitle} {$judgeName} ознакомившись с досудебным разбирательством и материалами дела,\n\n ПОСТАНОВИЛ:[/B][/CENTER]\n\n[LEFT][B]{$body}[/B][/LEFT]\n\n[RIGHT][B][B]{$judgeTitle}\n{$judgeName}\n Подпись: {$judgeSign}[/B][/B][/RIGHT]\n[CENTER][/CENTER][/TD]\n[/TR]\n[/TABLE]\n[CENTER][/CENTER]";

    return $output;
}

function dec_get_data(): array {
    $data = isset($_SESSION['dec_form']) && is_array($_SESSION['dec_form']) ? $_SESSION['dec_form'] : [];
    $satisfaction = isset($data['satisfaction']) ? (string)$data['satisfaction'] : '';
    $respondents = isset($data['respondents']) && is_array($data['respondents']) ? $data['respondents'] : [];
    if (empty($respondents)) {
        $respondents = [ [ 'name' => '', 'passport' => '', 'article' => '', 'term' => '', 'code_type' => '' ] ];
    }
    $rehabilitation = isset($data['rehabilitation']) && is_array($data['rehabilitation']) ? $data['rehabilitation'] : [];
    $costs_fraction = isset($data['costs_fraction']) ? (string)$data['costs_fraction'] : '';
    return [
        'satisfaction' => $satisfaction,
        'respondents' => array_map(static function($r){
            return [
                'name' => isset($r['name']) ? (string)$r['name'] : '',
                'passport' => isset($r['passport']) ? (string)$r['passport'] : '',
                'article' => isset($r['article']) ? (string)$r['article'] : '',
                'term' => isset($r['term']) ? (string)$r['term'] : '',
                'code_type' => isset($r['code_type']) ? (string)$r['code_type'] : '',
            ];
        }, $respondents),
        'rehabilitation' => array_map(static function($r){
            return [
                'name' => isset($r['name']) ? (string)$r['name'] : '',
                'passport' => isset($r['passport']) ? (string)$r['passport'] : '',
                'article' => isset($r['article']) ? (string)$r['article'] : '',
                'date' => isset($r['date']) ? (string)$r['date'] : '',
                'code_type' => isset($r['code_type']) ? (string)$r['code_type'] : '',
            ];
        }, $rehabilitation),
        'costs_fraction' => $costs_fraction,
    ];
}

function dec_save_data(array $input): void {
    $satisfaction = isset($input['dec_satisfaction']) ? (string)$input['dec_satisfaction'] : '';
    $names = isset($input['dec_resp_name']) && is_array($input['dec_resp_name']) ? $input['dec_resp_name'] : [];
    $passports = isset($input['dec_resp_passport']) && is_array($input['dec_resp_passport']) ? $input['dec_resp_passport'] : [];
    $articles = isset($input['dec_resp_article']) && is_array($input['dec_resp_article']) ? $input['dec_resp_article'] : [];
    $terms = isset($input['dec_resp_term']) && is_array($input['dec_resp_term']) ? $input['dec_resp_term'] : [];
    $codeTypes = isset($input['dec_resp_code_type']) && is_array($input['dec_resp_code_type']) ? $input['dec_resp_code_type'] : [];
    
    $rehabNames = isset($input['dec_rehab_name']) && is_array($input['dec_rehab_name']) ? $input['dec_rehab_name'] : [];
    $rehabPassports = isset($input['dec_rehab_passport']) && is_array($input['dec_rehab_passport']) ? $input['dec_rehab_passport'] : [];
    $rehabArticles = isset($input['dec_rehab_article']) && is_array($input['dec_rehab_article']) ? $input['dec_rehab_article'] : [];
    $rehabDates = isset($input['dec_rehab_date']) && is_array($input['dec_rehab_date']) ? $input['dec_rehab_date'] : [];
    $rehabCodeTypes = isset($input['dec_rehab_code_type']) && is_array($input['dec_rehab_code_type']) ? $input['dec_rehab_code_type'] : [];
    
    $costsFraction = isset($input['dec_costs_fraction']) ? (string)$input['dec_costs_fraction'] : '';

    $respondents = [];
    $max = max(count($names), count($passports), count($articles), count($terms), count($codeTypes));
    for ($i = 0; $i < $max; $i++) {
        $respondents[] = [
            'name' => isset($names[$i]) ? trim((string)$names[$i]) : '',
            'passport' => isset($passports[$i]) ? trim((string)$passports[$i]) : '',
            'article' => isset($articles[$i]) ? trim((string)$articles[$i]) : '',
            'term' => isset($terms[$i]) ? trim((string)$terms[$i]) : '',
            'code_type' => isset($codeTypes[$i]) ? trim((string)$codeTypes[$i]) : '',
        ];
    }

    $rehabilitation = [];
    $maxRehab = max(count($rehabNames), count($rehabPassports), count($rehabArticles), count($rehabDates), count($rehabCodeTypes));
    for ($i = 0; $i < $maxRehab; $i++) {
        $rehabilitation[] = [
            'name' => isset($rehabNames[$i]) ? trim((string)$rehabNames[$i]) : '',
            'passport' => isset($rehabPassports[$i]) ? trim((string)$rehabPassports[$i]) : '',
            'article' => isset($rehabArticles[$i]) ? trim((string)$rehabArticles[$i]) : '',
            'date' => isset($rehabDates[$i]) ? trim((string)$rehabDates[$i]) : '',
            'code_type' => isset($rehabCodeTypes[$i]) ? trim((string)$rehabCodeTypes[$i]) : '',
        ];
    }

    $_SESSION['dec_form'] = [
        'satisfaction' => $satisfaction,
        'respondents' => $respondents,
        'rehabilitation' => $rehabilitation,
        'costs_fraction' => $costsFraction,
    ];
}

function dec_sync_from_post(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dec_generate'])) {
        dec_save_data($_POST);
    }
}

function dec_generate_output(array $dpProfile, array $dec): string {
    $nowLong = dp_format_date_long_ru(new DateTime());
    $nowShort = dp_format_date_short_ru(new DateTime());

    $nowTime = date('H:i');

    $satisfactionText = '';
    switch($dec['satisfaction']) {
        case 'full': $satisfactionText = 'удовлетворить в полном объеме'; break;
        case 'partial': $satisfactionText = 'удовлетворить частично'; break;
        case 'deny': $satisfactionText = 'отказать в полном объеме'; break;
        default: $satisfactionText = 'удовлетворить частично';
    }

    $judgeTitle = isset($dpProfile['jt']) ? trim((string)$dpProfile['jt']) : '';
    $judgeName = isset($dpProfile['name']) ? trim((string)$dpProfile['name']) : '';
    $judgeSign = isset($dpProfile['sign']) ? trim((string)$dpProfile['sign']) : '';
    if ($judgeTitle === '') { $judgeTitle = 'Окружной судья'; }
    if ($judgeName === '') { $judgeName = 'Jonaton Jordan'; }
    if ($judgeSign === '') { $judgeSign = 'J.Jordan'; }

    if ($judgeTitle === 'Окружной судья') { $judgeTitleFace = 'Окружным судьей'; }
    if ($judgeTitle === 'Верховный судья') { $judgeTitleFace = 'Верховным судьей'; }
    if ($judgeTitle === 'Председатель Окружного суда') { $judgeTitleFace = 'Председателем Окружного суда'; }

    if ($judgeTitle === 'Окружной судья') { $judgeTitleFaceTwo = 'Окружного судьи'; }
    if ($judgeTitle === 'Верховный судья') { $judgeTitleFaceTwo = 'Верховного судьи'; }
    if ($judgeTitle === 'Председатель Окружного суда') { $judgeTitleFaceTwo = 'Председателя Окружного суда'; }

    if ($dec['satisfaction'] === 'deny') {
        // Отказ - используем заочное постановление
        $output = "[TABLE width=\"100%\"]\n[TR]\n[td][CENTER]\n[IMG width=\"300px\"]https://i.imgur.com/4ztRuAO.png[/IMG]\n\n\n[B]ОКРУЖНОЙ СУД ШТАТА САН-АНДРЕАС[/B][/CENTER]\n[RIGHT][B]{$nowShort}\n г. Лос-Сантос, Штат Сан-Андреас[/B][/RIGHT]\n[CENTER][B]ПОСТАНОВЛЕНИЕ\n(заочное)\n\n Окружной суд штата Сан-Андреас в лице {$judgeTitleFaceTwo} {$judgeName}, ознакомившись с настоящим исковым заявлением\n\n УСТАНОВИЛ:[/B][/CENTER]\n[B]Внимательно изучив материалы собранные службой маршалов штата, а также доказательства приложенные к материалам искового заявления, оценив позицию сторон по делу, Судом установлено следующее:\n\n Истец настоящего искового заявления пользуясь своим правом на обжалование в установленные сроки подал исковое заявление в защиту своих прав.\n\n Согласно статьи 13 главы 13 Судебного Кодекса, Суд имеет право Выносить судебный акт на основании представленных доказательств (включая свидетельские показания), а также на основании собственного мнения и внутреннего убеждения, с учетом всех обстоятельств и материалов дела. При рассмотрении искового заявления, суд руководствовался законодательной базой штата Сан-Андреас а именно:\n\n\n\n[CENTER][B]На основании вышеизложенного, рассмотрев все обстоятельства дела, выслушав стороны, а также изучив материалы дела,\n властью, данной мне законами штата Сан-Андреас, а также руководствуясь Главами 3, 4 и 13 Судебного кодекса, суд\n\n ПОСТАНОВИЛ:[/B][/CENTER]\n[LIST=1]\n[*][B]В исковых требованиях отказать в полном объеме.[/B]\n\n[/LIST]\nНастоящее постановление составлено {$judgeTitleFace} {$judgeName} {$nowShort} в {$nowTime}, [B][B][B]ступает в силу с момента публикации постановления[/B][/B][/B] и может быть обжаловано в апелляционном суде в течение 24 часов.\n\n[RIGHT][B]{$judgeTitle}\n {$judgeName}\n Подпись: {$judgeSign}[/B][/RIGHT]\n[CENTER][/CENTER][/B][/td]\n[/TR]\n[/TABLE]\n[B]\n[/B]";
    } else {
        // Обычное постановление
        $list = [];
        $list[] = "Исковые требования {$satisfactionText}.";

        foreach ($dec['respondents'] as $r) {
            $name = trim((string)$r['name']);
            $passport = trim((string)$r['passport']);
            $article = trim((string)$r['article']);
            $term = trim((string)$r['term']);
            $codeType = trim((string)$r['code_type']);
            
            if ($name === '' && $passport === '' && $article === '' && $term === '') { continue; }
            
            $prison = ($codeType === 'УК') ? 'Федеральной тюрьме' : 'КПЗ';
            $list[] = "Признать гражданина США {$name} [№пас. {$passport}] виновным в нарушении статей {$article} и назначить наказание в виде лишения свободы сроком на {$term} с отбыванием наказания в {$prison}.";
        }

        foreach ($dec['rehabilitation'] as $r) {
            $name = trim((string)$r['name']);
            $passport = trim((string)$r['passport']);
            $article = trim((string)$r['article']);
            $date = trim((string)$r['date']);
            $codeType = trim((string)$r['code_type']);
            
            if ($name === '' && $passport === '' && $article === '') { continue; }
            
            $list[] = "Реабилитировать гражданина США {$name} [№пасс. {$passport}] по статье {$article} {$codeType} вмененной ему {$date}";
        }

        $costsText = '';
        if (!empty(trim($dec['costs_fraction']))) {
            $costsText = "\n\n[B]Согласно ст. 27.9 Главы 27 Судебного кодекса, выплата судебных издержек возлагается на {$dec['costs_fraction']}.[/B]";
        }

        $listText = implode("\n[*]", $list);

        $output = "[TABLE]\n[TR]\n[TD][CENTER]\n[IMG width=\"300px\"]https://i.imgur.com/4ztRuAO.png[/IMG]\n\n\n[B]ОКРУЖНОЙ СУД ШТАТА САН-АНДРЕАС[/B][/CENTER]\n\n[RIGHT][B]{$nowLong}\n г. Лос-Сантос, Штат Сан-Андреас[/B][/RIGHT]\n\n[CENTER][B]ПОСТАНОВЛЕНИЕ\n\nОкружной суд штата Сан-Андреас в лице {$judgeTitleFaceTwo} {$judgeName}, ознакомившись с настоящим исковым заявлением\n\n УСТАНОВИЛ:[/B][/CENTER]\n\n[B]Внимательно изучив материалы собранные службой маршалов штата, а также доказательства приложенные к материалам искового заявления, оценив позицию сторон по делу, Судом установлено следующее:\n\n[B]Истец настоящего искового заявления пользуясь своим правом на обжалование в установленные сроки подал исковое заявление в защиту своих прав.\n\n[B]Согласно статьи 13 главы 13 Судебного Кодекса, Суд имеет право Выносить судебный акт на основании представленных доказательств (включая свидетельские показания), а также на основании собственного мнения и внутреннего убеждения, с учетом всех обстоятельств и материалов дела. При рассмотрении искового заявления, суд руководствовался законодательной базой штата Сан-Андреас а именно:[/B][B]\n\n[/B][CENTER][B]На основании вышеизложенного, рассмотрев все обстоятельства дела, выслушав стороны, а также изучив материалы дела,\nвластью, данной мне законами штата Сан-Андреас, а также руководствуясь Главами 3, 4 и 13 Судебного кодекса, суд\n\n ПОСТАНОВИЛ:[/B][/CENTER]\n[B][LIST=1]\n[*]{$listText}\n[/LIST][/B]{$costsText}\n\n[B]Настоящее постановление составлено {$judgeTitle} {$judgeName} {$nowLong} в {$nowTime}, вступает в силу с момента оглашения резолютивной части и может быть обжаловано в апелляционном суде в течение 24 часов.[/B]\n\n[RIGHT][B]{$judgeTitle}\n{$judgeName}\nПодпись: {$judgeSign}[/B][/RIGHT]\n[CENTER][/CENTER][/TD]\n[/TR]\n[/TABLE]";
    }

    return $output;
}


// Дип сик делал 
// Add these new functions to bind.php

function ann_get_data(): array {
    $data = isset($_SESSION['ann_form']) && is_array($_SESSION['ann_form']) ? $_SESSION['ann_form'] : [];
    return [
        'amount' => isset($data['amount']) ? (string)$data['amount'] : '',
    ];
}

function ann_save_data(array $input): void {
    $amount = isset($input['ann_amount']) ? (string)$input['ann_amount'] : '';
    
    $_SESSION['ann_form'] = [
        'amount' => $amount,
    ];
}

function ann_sync_from_post(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ann_generate'])) {
        ann_save_data($_POST);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_form']) && $_POST['clear_form'] === 'ann') {
        unset($_SESSION['ann_form']);
    }
}

function ann_generate_output(array $dpProfile): string {
    $amount = isset($_SESSION['ann_form']['amount']) ? (string)$_SESSION['ann_form']['amount'] : '11.111$';
    $judgeTitle = isset($dpProfile['jt']) ? trim((string)$dpProfile['jt']) : 'Председатель Окружного суда';
    $judgeName = isset($dpProfile['name']) ? trim((string)$dpProfile['name']) : 'Jonaton Jordan';
    $judgeSign = isset($dpProfile['sign']) ? trim((string)$dpProfile['sign']) : 'J.Jordan';
    $email = isset($dpProfile['email']) ? trim((string)$dpProfile['email']) : 'klacker@ls.gov';

    return "[TABLE]\n[TR]\n[TD]\n[CENTER]\n[B][IMG width=\"300px\"]https://i.imgur.com/EM32jEC.png[/IMG]\n\n[IMG]https://i.imgur.com/hHr7wZ4.png[/IMG]\n\nПОСТАНОВЛЕНИЕ \nВЕРХОВНОГО СУДА ШТАТА САН-АНДРЕАС\n\n[SIZE=4]Рассмотрев настоящее заявление об аннулирование судимостей от гражданина [B]Соединенных Штатов Америки, суд назначает сумму государственной пошлины равной {$amount}. В случае, если заявитель готов оплатить государственную пошлину, ему необходимо связаться с председателем окружного суда по адресу эл. почты [EMAIL]{$email}[/EMAIL] ((Discord: klacker)) и согласовать место и время встречи для прохождения процедуры аннулирования судимостей.[/B][/SIZE][/B]\n\n[/CENTER]\n[RIGHT][B]{$judgeTitle}\n{$judgeName}\nПодпись: {$judgeSign}[/B][/RIGHT]\n[/TD]\n[/TR]\n[/TABLE]";
}

function decann_get_data(): array {
    $data = isset($_SESSION['decann_form']) && is_array($_SESSION['decann_form']) ? $_SESSION['decann_form'] : [];
    return [
        'number' => isset($data['number']) ? (string)$data['number'] : 'ВС|ПЛ-111-'.date('d/m/Y').'-AR',
        'date' => isset($data['date']) ? (string)$data['date'] : date('d.m.Y'),
    ];
}

function decann_save_data(array $input): void {
    $number = isset($input['decann_number']) ? (string)$input['decann_number'] : '';
    $date = isset($input['decann_date']) ? (string)$input['decann_date'] : '';
    
    $_SESSION['decann_form'] = [
        'number' => $number,
        'date' => $date,
    ];
}

function decann_sync_from_post(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decann_generate'])) {
        decann_save_data($_POST);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_form']) && $_POST['clear_form'] === 'decann') {
        unset($_SESSION['decann_form']);
    }
}

function decann_generate_output(array $dpProfile): string {
    $number = isset($_SESSION['decann_form']['number']) ? (string)$_SESSION['decann_form']['number'] : 'ВС|ПЛ-111-'.date('d/m/Y').'-AR';
    $date = isset($_SESSION['decann_form']['date']) ? (string)$_SESSION['decann_form']['date'] : date('d.m.Y');
    $judgeTitle = isset($dpProfile['jt']) ? trim((string)$dpProfile['jt']) : 'Председатель Окружного суда';
    $judgeName = isset($dpProfile['name']) ? trim((string)$dpProfile['name']) : 'Jonaton Jordan';
    $judgeSign = isset($dpProfile['sign']) ? trim((string)$dpProfile['sign']) : 'J.Jordan';

    return "[TABLE]\n[TR]\n[TD]\n\n[CENTER][B][IMG width=\"275px\"]https://i.imgur.com/EM32jEC.png[/IMG]\n\n\n\n\n[IMG]https://lh5.googleusercontent.com/wqwUGHdEMuvoP1FwDpWQ7v4MESLgI1rtNxYlIAFAe4G2_kRx1uplqvCuqQsA4CtZTEFml1tzLrTJhgIK1X--Pme_M08QrLqarCM9GwSlD1n8PCwhrRzCSunFHZ38co5UI-XP5QOEBPjChOSAdVQoS6grFlhyepwjczMxRVc-WSLLg3LIhtIaQwskCJg2bg[/IMG]\n\n\n\n\nВЕРХОВНЫЙ СУД ШТАТА САН АНДРЕАС\n\n\nПостановление Верховного суда\n№ {$number}\n от {$date}[/B][/CENTER]\n[B]Рассмотрев заявление об аннулировании судимостей от гражданина штата Сан-Андреас, суд считает возможным удовлетворить его и аннулировать судимости в связи с деятельным раскаянием, а также в связи с фактическим отбытием наказания.\n\nГосударственная пошлина была получена от заявителя лично.[/B]\n[CENTER]\n\n[B]Руководствуясь Конституцией и Судебным Кодексом штата Сан-Андреас суд,\n\n\n ПОСТАНОВИЛ:[/B][/CENTER]\n[B]1. Аннулировать судимости заявителя, а также удалить их из личного дела.\n\nНастоящее постановление вступает в силу с момента его публикации на портале штата.[/B]\n\n[RIGHT][B]{$judgeTitle}\n{$judgeName}\n Подпись: {$judgeSign}[/B][/RIGHT][/TD]\n[/TR]\n[/TABLE]\n[CENTER][/CENTER]";
}

function deny_get_data(): array {
    $data = isset($_SESSION['deny_form']) && is_array($_SESSION['deny_form']) ? $_SESSION['deny_form'] : [];
    return [
        'reason' => isset($data['reason']) ? (string)$data['reason'] : 'deny',
    ];
}

function deny_save_data(array $input): void {
    $reason = isset($input['deny_reason']) ? (string)$input['deny_reason'] : '';
    
    $_SESSION['deny_form'] = [
        'reason' => $reason,
    ];
}

function deny_sync_from_post(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deny_generate'])) {
        deny_save_data($_POST);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_form']) && $_POST['clear_form'] === 'deny') {
        unset($_SESSION['deny_form']);
    }
}

function deny_generate_output(array $dpProfile): string {
    $reason = isset($_SESSION['deny_form']['reason']) ? (string)$_SESSION['deny_form']['reason'] : 'deny';
    $judgeTitle = isset($dpProfile['jt']) ? trim((string)$dpProfile['jt']) : 'Председатель Окружного суда';
    $judgeName = isset($dpProfile['name']) ? trim((string)$dpProfile['name']) : 'Jonaton Jordan';
    $judgeSign = isset($dpProfile['sign']) ? trim((string)$dpProfile['sign']) : 'J.Jordan';
    
    $message = ($reason === 'deny') 
        ? "Рассмотрев настоящее заявление об аннулирование судимостей от гражданина Соединенных Штатов Америки, суд уведомляет о несоответствии форме подачи заявления."
        : "Рассмотрев настоящее заявление об аннулирование судимостей от гражданина Соединенных Штатов Америки, суд уведомляет об отсутствии данных по указанному паспорту в базе штата. (( не тот сервер ))";

    return "[TABLE]\n[TR]\n[TD]\n[CENTER]\n[B][IMG width=\"300px\"]https://i.imgur.com/EM32jEC.png[/IMG]\n\n[IMG]https://i.imgur.com/hHr7wZ4.png[/IMG]\n\nПОСТАНОВЛЕНИЕ \nВЕРХОВНОГО СУДА ШТАТА САН-АНДРЕАС\n\n[SIZE=4]{$message}[/SIZE][/B]\n\n[/CENTER]\n[RIGHT][B]{$judgeTitle}\n{$judgeName}\nПодпись: {$judgeSign}[/B][/RIGHT]\n[/TD]\n[/TR]\n[/TABLE]";
}