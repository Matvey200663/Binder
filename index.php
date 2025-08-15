<?php
 require_once 'bind.php';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Биндер</title>
    <style>
        :root {
            --bg: #0b1220;
            --card: #101827;
            --muted: #9aa4b2;
            --text: #e5e7eb;
            --accent: #6d9cf8;
            --accent-2: #8b5cf6;
            --border: #1f2a44;
            --success: #22c55e;
            --danger: #ef4444;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, Cantarell, Noto Sans, Arial, "Apple Color Emoji", "Segoe UI Emoji";
            margin: 0;
            background: radial-gradient(1200px 600px at 0% 0%, rgba(109,156,248,0.08), transparent),
                        radial-gradient(1000px 500px at 100% 0%, rgba(139,92,246,0.08), transparent),
                        var(--bg);
            color: var(--text);
        }
        .content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 20px 40px;
        }
        .page-title {
            margin: 0 0 6px;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 0.2px;
        }
        .page-note {
            margin: 0 0 24px;
            color: var(--muted);
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }
        @media (max-width: 1100px) { .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 720px) { .grid { grid-template-columns: 1fr; } }

        .card {
            background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.02));
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.25);
            padding: 18px;
            backdrop-filter: blur(4px);
        }
        .card h3 {
            margin: 0 0 12px;
            font-size: 18px;
            font-weight: 700;
        }
        .form-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        .form-row label { min-width: 140px; color: var(--muted); }
        @media (max-width: 600px) {
            .form-row { flex-direction: column; align-items: stretch; }
            .form-row label { min-width: auto; }
        }

        .styled-input, textarea.Dec_Textarea, .styled-checkbox { 
            width: 100%;
            background: rgba(255,255,255,0.04);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 12px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .styled-input:focus, textarea.Dec_Textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(109,156,248,0.2);
        }
        .styled-checkbox { width: auto; height: 18px; }
        textarea.Dec_Textarea { height: 120px; resize: vertical; }

        .styled-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
            color: white;
            padding: 10px 14px;
            border: 0;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            width: 100%;
            transition: transform .06s ease, box-shadow .2s ease;
            box-shadow: 0 8px 20px rgba(109,156,248,0.25);
        }
        .styled-button:hover { transform: translateY(-1px); }
        .styled-button:active { transform: translateY(0); }

        .btn-small { 
            background: rgba(255,255,255,0.06);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 8px; 
            padding: 6px 10px; 
            cursor: pointer; 
        }
        .btn-small:hover { background: rgba(255,255,255,0.08); }
        .btn-danger { background: var(--danger); color: #fff; border-color: var(--danger); }
        .btn-danger:hover { filter: brightness(0.95); }

        .result textarea {
            width: 100%;
            height: 300px;
            background: rgba(255,255,255,0.03);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px;
        }

        .section-title { color: var(--muted); font-weight: 700; margin: 12px 0 8px; font-size: 13px; text-transform: uppercase; letter-spacing: .08em; }
        .DC-form_main { display: contents; }
        .app-respondent-row { flex-wrap: wrap; align-items: flex-start; gap: 10px 12px; }
        .app-respondent-row > label { flex: 0 0 100%; color: var(--text); font-weight: 600; }
        .input-group { display: flex; flex-direction: column; gap: 6px; flex: 1 1 260px; min-width: 240px; }
        .input-group .field-note { font-size: 12px; color: var(--muted); }
        .dec-respondent-row, .dec-rehab-row { flex-wrap: wrap; align-items: flex-start; gap: 10px 12px; }
        .dec-respondent-row > label, .dec-rehab-row > label { flex: 0 0 100%; color: var(--text); font-weight: 600; }
        .radioContainer label { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
        .radioContainer input[type="radio"] { margin: 0; }
    </style>
</head>
<body>
         <script>
           // Глобальная переменная для хранения типа формы для очистки
      var currentFormToClear = '';

      document.addEventListener('DOMContentLoaded', function() {
        // Показываем предупреждение о потере данных при перезагрузке
        var warning = document.getElementById('data-loss-warning');
        if (warning) {
          warning.style.display = 'block';
        }
        
        // Скрываем предупреждение через 5 секунд
        setTimeout(function() {
          if (warning) {
            warning.style.display = 'none';
          }
        }, 5000);
       
      var respWrap = document.getElementById('acc-respondents');
      var addRespBtn = document.getElementById('acc-add-respondent');
      if (addRespBtn && respWrap) {
        addRespBtn.addEventListener('click', function() {
          var idx = respWrap.querySelectorAll('.acc-respondent-row').length + 1;
          var div = document.createElement('div');
          div.className = 'form-row acc-respondent-row';
          div.innerHTML = '<label>Ответчик №'+idx+'</label>'+
            '<input class="styled-input" name="acc_resp_fraction[]" list="fractionlist" placeholder="Фракция">'+
            '<button class="btn-small btn-danger acc-remove-respondent" type="button" aria-label="Удалить ответчика">Удалить<\/button>';
          respWrap.appendChild(div);
        });
        respWrap.addEventListener('click', function(e) {
          if (e.target && e.target.classList.contains('acc-remove-respondent')) {
            var row = e.target.closest('.acc-respondent-row');
            if (row) row.remove();
            Array.from(respWrap.querySelectorAll('.acc-respondent-row label')).forEach(function(label, i){
              label.textContent = 'Ответчик №' + (i + 1);
            });
          }
        });
      }
      var camWrap = document.getElementById('acc-cameras');
      var addCamBtn = document.getElementById('acc-add-camera');
      if (addCamBtn && camWrap) {
        addCamBtn.addEventListener('click', function() {
          var row = document.createElement('div');
          row.className = 'form-row acc-camera-row';
          row.innerHTML = '<input class="styled-input" name="acc_cameras[]" type="text" placeholder="Место">'+
            '<button class="btn-small btn-danger acc-remove-camera" type="button" aria-label="Удалить камеру">Удалить<\/button>';
          camWrap.appendChild(row);
        });
        camWrap.addEventListener('click', function(e) {
          if (e.target && e.target.classList.contains('acc-remove-camera')) {
            var row = e.target.closest('.acc-camera-row');
            if (row) row.remove();
          }
        });
      }
      var appRespWrap = document.getElementById('app-respondents');
      var addAppRespBtn = document.getElementById('app-add-respondent');
      if (addAppRespBtn && appRespWrap) {
        addAppRespBtn.addEventListener('click', function() {
          var aidx = appRespWrap.querySelectorAll('.app-respondent-row').length + 1;
          var div = document.createElement('div');
          div.className = 'form-row app-respondent-row';
          div.innerHTML = '<label>Ответчик №'+aidx+'</label>'+
            '<div class=\"input-group\"><span class=\"field-note\">Фракция<\/span><input class=\"styled-input\" name=\"app_resp_fraction[]\" list=\"fractionlist\" placeholder=\"Фракция\"><\/div>'+
            '<div class=\"input-group\"><span class=\"field-note\">Имя Фамилия<\/span><input class=\"styled-input\" name=\"app_resp_name[]\" type=\"text\" placeholder=\"Имя Фамилия\"><\/div>'+
            '<div class=\"input-group\" style=\"max-width:220px\"><span class=\"field-note\">№ Паспорт<\/span><input class=\"styled-input\" name=\"app_resp_passport[]\" type=\"text\" placeholder=\"№ пасс.\"><\/div>'+
            '<button class=\"btn-small btn-danger app-remove-respondent\" type=\"button\" aria-label=\"Удалить ответчика\">Удалить<\/button>';
          appRespWrap.appendChild(div);
        });
        appRespWrap.addEventListener('click', function(e) {
          if (e.target && e.target.classList.contains('app-remove-respondent')) {
            var row = e.target.closest('.app-respondent-row');
            if (row) row.remove();
            Array.from(appRespWrap.querySelectorAll('.app-respondent-row label')).forEach(function(label, i){
              label.textContent = 'Ответчик №' + (i + 1);
            });
          }
                 });
       }
       var decRespWrap = document.getElementById('dec-respondents');
       var addDecRespBtn = document.getElementById('dec-add-respondent');
       if (addDecRespBtn && decRespWrap) {
         addDecRespBtn.addEventListener('click', function() {
           var didx = decRespWrap.querySelectorAll('.dec-respondent-row').length + 1;
           var div = document.createElement('div');
           div.className = 'form-row dec-respondent-row';
           div.innerHTML = '<label>Ответчик №'+didx+'</label>'+
             '<div class=\"input-group\"><span class=\"field-note\">Имя Фамилия<\/span><input class=\"styled-input\" name=\"dec_resp_name[]\" type=\"text\" placeholder=\"Имя Фамилия\"><\/div>'+
             '<div class=\"input-group\" style=\"max-width:180px\"><span class=\"field-note\">№ Паспорт<\/span><input class=\"styled-input\" name=\"dec_resp_passport[]\" type=\"text\" placeholder=\"№ пасс.\"><\/div>'+
             '<div class=\"input-group\" style=\"max-width:180px\"><span class=\"field-note\">Статья (Указывать УК/АК)<\/span><input class=\"styled-input\" name=\"dec_resp_article[]\" type=\"text\" placeholder=\"Статья УК/АК\"><\/div>'+
             '<div class=\"input-group\" style=\"max-width:180px\"><span class=\"field-note\">Срок<\/span><input class=\"styled-input\" name=\"dec_resp_term[]\" type=\"text\" placeholder=\"45 лет\"><\/div>'+
             '<div class=\"input-group\" style=\"max-width:120px\"><span class=\"field-note\">Кодекс<\/span><select class=\"styled-input\" name=\"dec_resp_code_type[]\"><option value=\"\">Выбрать<\/option><option value=\"УК\">УК<\/option><option value=\"АК\">АК<\/option><\/select><\/div>'+
             '<button class=\"btn-small btn-danger dec-remove-respondent\" type=\"button\" aria-label=\"Удалить ответчика\">Удалить<\/button>';
           decRespWrap.appendChild(div);
         });
         decRespWrap.addEventListener('click', function(e) {
           if (e.target && e.target.classList.contains('dec-remove-respondent')) {
             var row = e.target.closest('.dec-respondent-row');
             if (row) row.remove();
             Array.from(decRespWrap.querySelectorAll('.dec-respondent-row label')).forEach(function(label, i){
               label.textContent = 'Ответчик №' + (i + 1);
             });
           }
         });
       }
       var decRehabWrap = document.getElementById('dec-rehabilitation');
       var addDecRehabBtn = document.getElementById('dec-add-rehab');
       if (addDecRehabBtn && decRehabWrap) {
         addDecRehabBtn.addEventListener('click', function() {
           var row = document.createElement('div');
           row.className = 'form-row dec-rehab-row';
           row.innerHTML = '<div class=\"input-group\"><span class=\"field-note\">Имя Фамилия<\/span><input class=\"styled-input\" name=\"dec_rehab_name[]\" type=\"text\" placeholder=\"Имя Фамилия\"><\/div>'+
             '<div class=\"input-group\" style=\"max-width:180px\"><span class=\"field-note\">№ Паспорт<\/span><input class=\"styled-input\" name=\"dec_rehab_passport[]\" type=\"text\" placeholder=\"№ пасс.\"><\/div>'+
             '<div class=\"input-group\" style=\"max-width:180px\"><span class=\"field-note\">Статья (Указывать УК/АК)<\/span><input class=\"styled-input\" name=\"dec_rehab_article[]\" type=\"text\" placeholder=\"Статья УК/АК\"><\/div>'+
             '<div class=\"input-group\" style=\"max-width:120px\"><span class=\"field-note\">Кодекс<\/span><select class=\"styled-input\" name=\"dec_rehab_code_type[]\"><option value=\"\">Выбрать<\/option><option value=\"УК\">УК<\/option><option value=\"АК\">АК<\/option><\/select><\/div>'+
             '<div class=\"input-group\" style=\"max-width:180px\"><span class=\"field-note\">Дата<\/span><input class=\"styled-input\" name=\"dec_rehab_date[]\" type=\"text\" placeholder=\"12.12.2025\"><\/div>'+
             '<button class=\"btn-small btn-danger dec-remove-rehab\" type=\"button\" aria-label=\"Удалить реабилитацию\">Удалить<\/button>';
           decRehabWrap.appendChild(row);
         });
         decRehabWrap.addEventListener('click', function(e) {
           if (e.target && e.target.classList.contains('dec-remove-rehab')) {
             var row = e.target.closest('.dec-rehab-row');
             if (row) row.remove();
           }
                   });
        }

        // Функции для модального окна очистки
        window.showClearConfirm = function(formType) {
          currentFormToClear = formType;
          document.getElementById('clearConfirmModal').style.display = 'block';
        };

        window.hideClearConfirm = function() {
          document.getElementById('clearConfirmModal').style.display = 'none';
          currentFormToClear = '';
        };

        window.clearForm = function() {
          // Создаем скрытую форму для отправки POST-запроса
          var form = document.createElement('form');
          form.method = 'POST';
          form.style.display = 'none';
          
          var input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'clear_form';
          input.value = currentFormToClear;
          
          form.appendChild(input);
          document.body.appendChild(form);
          
          if (currentFormToClear === 'acc') {
            // Очищаем форму "Принятие иска"
            document.getElementById('acc-form').reset();
            // Удаляем все динамически добавленные поля
            var accRespondents = document.getElementById('acc-respondents');
            var accCameras = document.getElementById('acc-cameras');
            
            // Оставляем только первое поле ответчика
            while (accRespondents.children.length > 1) {
              accRespondents.removeChild(accRespondents.lastChild);
            }
            
            // Оставляем только первое поле камеры
            while (accCameras.children.length > 1) {
              accCameras.removeChild(accCameras.lastChild);
            }
            
            // Обновляем номера ответчиков
            Array.from(accRespondents.querySelectorAll('.acc-respondent-row label')).forEach(function(label, i){
              label.textContent = 'Ответчик №' + (i + 1);
            });
            
          } else if (currentFormToClear === 'app') {
            // Очищаем форму "Назначение иска"
            document.getElementById('app-form').reset();
            // Удаляем все динамически добавленные поля
            var appRespondents = document.getElementById('app-respondents');
            
            // Оставляем только первое поле ответчика
            while (appRespondents.children.length > 1) {
              appRespondents.removeChild(appRespondents.lastChild);
            }
            
            // Обновляем номера ответчиков
            Array.from(appRespondents.querySelectorAll('.app-respondent-row label')).forEach(function(label, i){
              label.textContent = 'Ответчик №' + (i + 1);
            });
            
          } else if (currentFormToClear === 'dec') {
            // Очищаем форму "Решение"
            document.getElementById('dec-form').reset();
            // Удаляем все динамически добавленные поля
            var decRespondents = document.getElementById('dec-respondents');
            var decRehabilitation = document.getElementById('dec-rehabilitation');
            
            // Оставляем только первое поле ответчика
            while (decRespondents.children.length > 1) {
              decRespondents.removeChild(decRespondents.lastChild);
            }
            
            // Удаляем все поля реабилитации
            while (decRehabilitation.children.length > 1) {
              decRehabilitation.removeChild(decRehabilitation.lastChild);
            }
            
            // Обновляем номера ответчиков
            Array.from(decRespondents.querySelectorAll('.dec-respondent-row label')).forEach(function(label, i){
              label.textContent = 'Ответчик №' + (i + 1);
            });
          }
          
          // Отправляем форму для очистки данных из сессии
          form.submit();
        };

        // Закрытие модального окна при клике вне его
        document.getElementById('clearConfirmModal').addEventListener('click', function(e) {
          if (e.target === this) {
            hideClearConfirm();
          }
        });
      });
      </script>
    <?php if (function_exists('dp_sync_profile_from_post')) { dp_sync_profile_from_post(); } ?>
    <?php $dp = function_exists('dp_get_profile') ? dp_get_profile() : ['jt'=>'','name'=>'','email'=>'','sign'=>'']; ?>
    <article class="content px-4">
        <h1 class="page-title">Биндер</h1>
        <p class="page-note">Если в процессе работы будут замечены какие-то проблемы или ошибки, пишите в Discord: klacker</p>
        <div id="data-loss-warning" style="display: none; background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); border-radius: 10px; padding: 12px; margin-bottom: 20px; color: var(--danger);">
            <strong>⚠️ Внимание!</strong> При перезагрузке страницы данные форм могут быть утеряны. Сохраняйте важную информацию.
        </div>
        <div class="grid">
        <form class="card" method="post">
            <div class="form-row">
                <label for="dp_jt">Должность:</label>
                <input id="dp_jt" name="dp_jt" class="styled-input" list="jt" placeholder="Должность" value="<?= isset($dp['jt']) ? dp_h($dp['jt']) : '' ?>">
            </div>
            <div class="form-row">
                <label for="dp_name">Имя Фамилия:</label>
                <input id="dp_name" name="dp_name" class="styled-input" type="text" placeholder="Имя Фамилия" value="<?= isset($dp['name']) ? dp_h($dp['name']) : '' ?>">
            </div>
            <div class="form-row">
                <label for="dp_email">Почта: (ПОЧТА=ДИСКОРД)</label>
                <input id="dp_email" name="dp_email" class="styled-input" type="text" placeholder="Почта" value="<?= isset($dp['email']) ? dp_h($dp['email']) : '' ?>">
            </div>
            <div class="form-row">
                <label for="dp_sign">Подпись/Печать:</label>
                <input id="dp_sign" name="dp_sign" class="styled-input" type="text" placeholder="Подпись/Печать" value="<?= isset($dp['sign']) ? dp_h($dp['sign']) : '' ?>">
            </div>
                         <button class="styled-button" type="submit" name="dp_save" value="1">Сохранить</button>
             <button class="styled-button" type="submit" name="dp_clear" value="1" style="background: linear-gradient(90deg, var(--danger), #dc2626); margin-top: 8px;">Очистить сессию</button>
            <datalist id="jt">
                <option>Окружной судья</option>
                <option>Председатель Окружного суда</option>
                <option>Верховный судья</option>
                <option>Судебный маршал</option>
                <option>Зам.Директора USMS</option>
                <option>Директор USMS</option>
            </datalist>
        </form>
        <div class="DC-form_main">
            <div class="card">
                <?php if (function_exists('acc_sync_from_post')) { acc_sync_from_post(); } ?>
                <?php $acc = function_exists('acc_get_data') ? acc_get_data() : ['record_date'=>date('Y-m-d'),'cameras'=>[],'respondents'=>[['fraction'=>'']]]; ?>
                <form method="post" id="acc-form">
                    <h3>Принятие иска</h3>

                    <div>Ответчики</div>
                    <div id="acc-respondents">
                        <?php $idx = 1; foreach ($acc['respondents'] as $resp): ?>
                        <div class="form-row acc-respondent-row">
                            <label>Ответчик №<?= $idx ?></label>
                            <input class="styled-input" name="acc_resp_fraction[]" list="fractionlist" placeholder="Фракция" value="<?= dp_h($resp['fraction']) ?>">
                            <button class="btn-small btn-danger acc-remove-respondent" type="button" aria-label="Удалить ответчика">Удалить</button>
                        </div>
                        <?php $idx++; endforeach; ?>
                    </div>
                    <button class="styled-button" type="button" id="acc-add-respondent">Добавить ответчика</button>

                    <div style="margin-top:15px">За какое число записи?</div>
                    <input class="styled-input" type="date" name="acc_record_date" value="<?= dp_h($acc['record_date']) ?>">

                    <div style="margin-top:15px">Откуда камеры?</div>
                    <div id="acc-cameras">
                        <?php if (empty($acc['cameras'])): ?>
                            <div class="form-row acc-camera-row">
                                <input class="styled-input" name="acc_cameras[]" type="text" placeholder="Например: Мэрия">
                                <button class="btn-small btn-danger acc-remove-camera" type="button" aria-label="Удалить камеру">Удалить</button>
                            </div>
                        <?php else: foreach ($acc['cameras'] as $cam): ?>
                            <div class="form-row acc-camera-row">
                                <input class="styled-input" name="acc_cameras[]" type="text" placeholder="Место" value="<?= dp_h($cam) ?>">
                                <button class="btn-small btn-danger acc-remove-camera" type="button" aria-label="Удалить камеру">Удалить</button>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <button class="styled-button" type="button" id="acc-add-camera">Добавить камеру</button>

                                         <div style="margin-top:15px"></div>
                     <button class="styled-button" type="submit" name="acc_generate" value="1">Сформировать</button>
                     <button class="styled-button" type="button" onclick="showClearConfirm('acc')" style="background: linear-gradient(90deg, var(--danger), #dc2626); margin-top: 8px;">Очистить форму</button>
                </form>
                <?php if (isset($_POST['acc_generate']) && function_exists('acc_generate_output')): ?>
                    <?php $acc_now = acc_get_data(); $output = acc_generate_output($dp, $acc_now); ?>
                    <div class="result"><textarea style="width:100%; height:300px;"><?= dp_h($output) ?></textarea></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <?php if (function_exists('app_sync_from_post')) { app_sync_from_post(); } ?>
                <?php $app = function_exists('app_get_data') ? app_get_data() : ['hearing'=>date('Y-m-d\TH:i'),'is_closed'=>false,'respondents'=>[['fraction'=>'','name'=>'','passport'=>'']]]; ?>
                <form method="post" id="app-form">
                    <h3>Назначение иска</h3>

                    <div>Время заседания</div>
                    <input class="styled-input" type="datetime-local" name="app_datetime" value="<?= dp_h($app['hearing']) ?>">

                    <div class="form-row">
                        <label for="app_closed">Суд закрытый?</label>
                        <input id="app_closed" class="styled-checkbox" type="checkbox" name="app_closed" <?= !empty($app['is_closed']) ? 'checked' : '' ?>>
                    </div>
                    
                    <div>Ответчики</div>
                    <div id="app-respondents">
                        <?php $aidx = 1; foreach ($app['respondents'] as $r): ?>
                        <div class="form-row app-respondent-row">
                            <label>Ответчик №<?= $aidx ?></label>
                            <div class="input-group">
                                <span class="field-note">Фракция</span>
                                <input class="styled-input" name="app_resp_fraction[]" list="fractionlist" placeholder="Фракция" value="<?= dp_h($r['fraction']) ?>">
                            </div>
                            <div class="input-group">
                                <span class="field-note">Имя Фамилия</span>
                                <input class="styled-input" name="app_resp_name[]" type="text" placeholder="Имя Фамилия" value="<?= dp_h($r['name']) ?>">
                            </div>
                            <div class="input-group" style="max-width:220px">
                                <span class="field-note">№ Паспорт</span>
                                <input class="styled-input" name="app_resp_passport[]" type="text" placeholder="№ пасс." value="<?= dp_h($r['passport']) ?>">
                            </div>
                            <button class="btn-small btn-danger app-remove-respondent" type="button" aria-label="Удалить ответчика">Удалить</button>
                        </div>
                        <?php $aidx++; endforeach; ?>
                    </div>
                    <button class="styled-button" type="button" id="app-add-respondent">Добавить ответчика</button>

                                         <div style="margin-top:15px"></div>
                     <button class="styled-button" type="submit" name="app_generate" value="1">Сформировать</button>
                     <button class="styled-button" type="button" onclick="showClearConfirm('app')" style="background: linear-gradient(90deg, var(--danger), #dc2626); margin-top: 8px;">Очистить форму</button>
                </form>
                <?php if (isset($_POST['app_generate']) && function_exists('app_generate_output')): ?>
                    <?php $app_now = app_get_data(); $app_out = app_generate_output($dp, $app_now); ?>
                    <div class="result"><textarea style="width:100%; height:300px;"><?= dp_h($app_out) ?></textarea></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <?php if (function_exists('dec_sync_from_post')) { dec_sync_from_post(); } ?>
                <?php $dec = function_exists('dec_get_data') ? dec_get_data() : ['satisfaction'=>'','respondents'=>[['name'=>'','passport'=>'','article'=>'','term'=>'','code_type'=>'']],'rehabilitation'=>[],'costs_fraction'=>'']; ?>
                <form method="post" id="dec-form">
                    <h3>Решение</h3>

                    <div class="section-title">Удовлетворение требований</div>
                    <div class="radioContainer">
                        <label>
                            <input type="radio" name="dec_satisfaction" value="full" <?= $dec['satisfaction'] === 'full' ? 'checked' : '' ?>>
                            В полном объеме
                        </label>
                        <label>
                            <input type="radio" name="dec_satisfaction" value="partial" <?= $dec['satisfaction'] === 'partial' ? 'checked' : '' ?>>
                            Частично
                        </label>
                        <label>
                            <input type="radio" name="dec_satisfaction" value="deny" <?= $dec['satisfaction'] === 'deny' ? 'checked' : '' ?>>
                            В требованиях отказать
                        </label>
                    </div>
                    
                    <div class="section-title">Ответчики</div>
                    <div id="dec-respondents">
                        <?php $didx = 1; foreach ($dec['respondents'] as $r): ?>
                        <div class="form-row dec-respondent-row">
                            <label>Ответчик №<?= $didx ?></label>
                            <div class="input-group">
                                <span class="field-note">Имя Фамилия</span>
                                <input class="styled-input" name="dec_resp_name[]" type="text" placeholder="Имя Фамилия" value="<?= dp_h($r['name']) ?>">
                            </div>
                            <div class="input-group" style="max-width:180px">
                                <span class="field-note">№ Паспорт</span>
                                <input class="styled-input" name="dec_resp_passport[]" type="text" placeholder="№ пасс." value="<?= dp_h($r['passport']) ?>">
                            </div>
                            <div class="input-group" style="max-width:180px">
                                <span class="field-note">Статья (Указывать УК/АК)</span>
                                <input class="styled-input" name="dec_resp_article[]" type="text" placeholder="Статья УК/АК" value="<?= dp_h($r['article']) ?>">
                            </div>
                            <div class="input-group" style="max-width:180px">
                                <span class="field-note">Срок</span>
                                <input class="styled-input" name="dec_resp_term[]" type="text" placeholder="45 лет" value="<?= dp_h($r['term']) ?>">
                            </div>
                            <div class="input-group" style="max-width:120px">
                                <span class="field-note">Место наказания</span>
                                <select class="styled-input" name="dec_resp_code_type[]">
                                    <option value="">Выбрать</option>
                                    <option value="ФТ" <?= $r['code_type'] === 'ФТ' ? 'selected' : '' ?>>ФТ</option>
                                    <option value="КПЗ" <?= $r['code_type'] === 'КПЗ' ? 'selected' : '' ?>>КПЗ</option>
                                </select>
                            </div>
                            <button class="btn-small btn-danger dec-remove-respondent" type="button" aria-label="Удалить ответчика">Удалить</button>
                        </div>
                        <?php $didx++; endforeach; ?>
                    </div>
                    <button class="styled-button" type="button" id="dec-add-respondent">Добавить ответчика</button>

                    <div class="section-title">Реабилитация</div>
                    <div id="dec-rehabilitation">
                        <?php if (empty($dec['rehabilitation'])): ?>
                            <div class="form-row dec-rehab-row">
                                <div class="input-group">
                                    <span class="field-note">Имя Фамилия</span>
                                    <input class="styled-input" name="dec_rehab_name[]" type="text" placeholder="Имя Фамилия">
                                </div>
                                <div class="input-group" style="max-width:180px">
                                    <span class="field-note">№ Паспорт</span>
                                    <input class="styled-input" name="dec_rehab_passport[]" type="text" placeholder="№ пасс.">
                                </div>
                                <div class="input-group" style="max-width:180px">
                                    <span class="field-note">Статья (Указывать УК/АК)</span>
                                    <input class="styled-input" name="dec_rehab_article[]" type="text" placeholder="Статья УК/АК">
                                </div>

                                <div class="input-group" style="max-width:180px">
                                    <span class="field-note">Дата</span>
                                    <input class="styled-input" name="dec_rehab_date[]" type="text" placeholder="12.12.2025">
                                </div>
                                <button class="btn-small btn-danger dec-remove-rehab" type="button" aria-label="Удалить реабилитацию">Удалить</button>
                            </div>
                        <?php else: foreach ($dec['rehabilitation'] as $r): ?>
                            <div class="form-row dec-rehab-row">
                                <div class="input-group">
                                    <span class="field-note">Имя Фамилия</span>
                                    <input class="styled-input" name="dec_rehab_name[]" type="text" placeholder="Имя Фамилия" value="<?= dp_h($r['name']) ?>">
                                </div>
                                <div class="input-group" style="max-width:180px">
                                    <span class="field-note">№ Паспорт</span>
                                    <input class="styled-input" name="dec_rehab_passport[]" type="text" placeholder="№ пасс." value="<?= dp_h($r['passport']) ?>">
                                </div>
                                <div class="input-group" style="max-width:180px">
                                    <span class="field-note">Статья (Указывать УК/АК)</span>
                                    <input class="styled-input" name="dec_rehab_article[]" type="text" placeholder="Статья УК/АК" value="<?= dp_h($r['article']) ?>">
                                </div>

                                <div class="input-group" style="max-width:180px">
                                    <span class="field-note">Дата</span>
                                    <input class="styled-input" name="dec_rehab_date[]" type="text" placeholder="12.12.2025" value="<?= dp_h($r['date']) ?>">
                                </div>
                                <button class="btn-small btn-danger dec-remove-rehab" type="button" aria-label="Удалить реабилитацию">Удалить</button>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <button class="styled-button" type="button" id="dec-add-rehab">Добавить реабилитацию</button>

                    <div class="section-title">Издержки</div>
                    <div class="form-row">
                        <label for="dec_costs_fraction">Возложить выплаты на:</label>
                        <input id="dec_costs_fraction" class="styled-input" name="dec_costs_fraction" list="fractionlist" placeholder="Выберите фракцию" value="<?= dp_h($dec['costs_fraction']) ?>">
                    </div>

                                         <div style="margin-top:15px"></div>
                     <button class="styled-button" type="submit" name="dec_generate" value="1">Сформировать</button>
                     <button class="styled-button" type="button" onclick="showClearConfirm('dec')" style="background: linear-gradient(90deg, var(--danger), #dc2626); margin-top: 8px;">Очистить форму</button>
                </form>
                <?php if (isset($_POST['dec_generate']) && function_exists('dec_generate_output')): ?>
                    <?php $dec_now = dec_get_data(); $dec_out = dec_generate_output($dp, $dec_now); ?>
                    <div class="result"><textarea style="width:100%; height:300px;"><?= dp_h($dec_out) ?></textarea></div>
                <?php endif; ?>
            </div>
            <!-- Делал дипсик ---------------------------------------------------------------- -->
            <?php 
            $dpProfile = dp_get_profile();
            $judgeTitle = isset($dpProfile['jt']) ? trim((string)$dpProfile['jt']) : '';
            if ($judgeTitle === '') { $judgeTitle = 'Окружной судья'; }
            if ($judgeTitle === 'Председатель Окружного суда' || $judgeTitle === 'Верховный судья'): ?>
              <div class="card">
                <?php if (function_exists('ann_sync_from_post')) { ann_sync_from_post(); } ?>
                <?php $ann = function_exists('ann_get_data') ? ann_get_data() : ['amount'=>'']; ?>
                <form method="post" id="ann-form">
                    <h3>Аннулирование</h3>
                    
                    <div class="form-row">
                        <label for="ann_amount">Сумма пошлины:</label>
                        <input id="ann_amount" class="styled-input" name="ann_amount" type="text" placeholder="20.000$">
                    </div>
                    
                    <div style="margin-top:15px"></div>
                    <button class="styled-button" type="submit" name="ann_generate" value="1">Сформировать</button>
                </form>
                <?php if (isset($_POST['ann_generate']) && function_exists('ann_generate_output')): ?>
                    <?php $ann_now = ann_get_data(); $ann_out = ann_generate_output($dp, $ann_now); ?>
                    <div class="result"><textarea style="width:100%; height:300px;"><?= dp_h($ann_out) ?></textarea></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <?php if (function_exists('decann_sync_from_post')) { decann_sync_from_post(); } ?>
                <?php $decann = function_exists('decann_get_data') ? decann_get_data() : ['number'=>'','date'=>'']; ?>
                <form method="post" id="decann-form">
                    <h3>Постановление об аннулировании</h3>
                    
                    <div class="form-row">
                        <label for="decann_number">Номер постановления:</label>
                        <input id="decann_number" class="styled-input" name="decann_number" type="text" placeholder="Номер постановления">
                    </div>
                    
                    <div class="form-row">
                        <label for="decann_date">Дата:</label>
                        <input id="decann_date" class="styled-input" type="text" name="decann_date" placeholder="15.08.2025" value="<?= dp_h($decann['date']) ?>">
                    </div>
                    
                    <div style="margin-top:15px"></div>
                    <button class="styled-button" type="submit" name="decann_generate" value="1">Сформировать</button>
                </form>
                <?php if (isset($_POST['decann_generate']) && function_exists('decann_generate_output')): ?>
                    <?php $decann_now = decann_get_data(); $decann_out = decann_generate_output($dp, $decann_now); ?>
                    <div class="result"><textarea style="width:100%; height:300px;"><?= dp_h($decann_out) ?></textarea></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <?php if (function_exists('deny_sync_from_post')) { deny_sync_from_post(); } ?>
                <?php $deny = function_exists('deny_get_data') ? deny_get_data() : ['reason'=>'deny']; ?>
                <form method="post" id="deny-form">
                    <h3>Отказ в аннулировании</h3>
                    
                    <div class="radioContainer">
                        <label>
                            <input type="radio" name="deny_reason" value="deny" <?= $deny['reason'] === 'deny' ? 'checked' : '' ?>>
                            Отказ
                        </label>
                        <label>
                            <input type="radio" name="deny_reason" value="passport" <?= $deny['reason'] === 'passport' ? 'checked' : '' ?>>
                            Неправильный паспорт
                        </label>
                    </div>
                    
                    <div style="margin-top:15px"></div>
                    <button class="styled-button" type="submit" name="deny_generate" value="1">Сформировать</button>
                </form>
                <?php if (isset($_POST['deny_generate']) && function_exists('deny_generate_output')): ?>
                    <?php $deny_now = deny_get_data(); $deny_out = deny_generate_output($dp, $deny_now); ?>
                    <div class="result"><textarea style="width:100%; height:300px;"><?= dp_h($deny_out) ?></textarea></div>
                <?php endif; ?>
            </div>
          <?php endif; ?>
          <!-- ---------------------------------------------------------------- -->
        </div>

        <datalist id="fractionlist">
            <option>LSPD</option>
            <option>LSSD</option>
            <option>FIB</option>
            <option>GOV</option>
            <option>NG</option>
            <option>SASPA</option>
            <option>USMS</option>
        </datalist>
         </div>
    </article>

     <!-- Модальное окно подтверждения -->
     <div id="clearConfirmModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; backdrop-filter: blur(4px);">
         <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 24px; max-width: 400px; width: 90%; box-shadow: 0 20px 40px rgba(0,0,0,0.4);">
             <h3 style="margin: 0 0 16px; color: var(--danger);">Подтверждение очистки</h3>
             <p style="margin: 0 0 20px; color: var(--text);">Вы уверены, что хотите очистить форму? Это действие нельзя отменить.</p>
             <div style="display: flex; gap: 12px; justify-content: flex-end;">
                 <button onclick="hideClearConfirm()" style="background: rgba(255,255,255,0.06); color: var(--text); border: 1px solid var(--border); border-radius: 8px; padding: 10px 16px; cursor: pointer;">Отмена</button>
                 <button id="confirmClearBtn" onclick="clearForm()" style="background: var(--danger); color: white; border: 1px solid var(--danger); border-radius: 8px; padding: 10px 16px; cursor: pointer;">Очистить</button>
             </div>
         </div>
     </div>
</body>
</html>