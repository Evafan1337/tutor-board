<?php

$content = '';
$success = false;
$error_login = '';
$error_password = '';
$error_email = '';
$error_birthday = '';
$error_name = '';
$error_surname = '';
$error_city = '';
$error_patronymic = '';
$error_role = '';
$error_db = '';
$error_confirm = '';



if (!empty($_POST)) {
    $data = trimArray($_POST); //создала функцию для удаления пробелов
    if (
        !empty($data['login']) &&
        !empty($_POST['password']) && //оставила добавление пароля и подтверждения из пост на тот случай, если пользователь захочет пароль с пробелом
        !empty($data['surname']) &&
        !empty($data['name']) &&
        !empty($data['email']) &&
        !empty($data['birthday']) &&
        !empty($_POST['confirm']) &&
        !empty($data['city']) &&
        !empty($data['patronymic']) &&
        !empty($data['role'])
    ) {

        $login = $data['login'];
        $password = ($_POST['password']);
        $email = $data['email'];
        $city = $data['city'];
        $birthday = $data['birthday'];
        $name = $data['name'];
        $surname = $data['surname'];
        $patronymic = $data['patronymic'];
        $role = $data['role'];

        if (in_array($role, ['Репетитор', 'Клиент'])) {
            if (4 <= strlen($login) and strlen($login) <= 10) {
                if (preg_match('#^[a-zA-Z0-9]+$#', $login)) {
                    if (6 <= strlen($password) and strlen($password) <= 12) {
                        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            if (preg_match('#^\d{4}-\d{2}-\d{2}$#', $birthday)) {
                                $birthday_check = explode('-', $birthday);
                                $date_correct = checkdate(
                                    $birthday_check[1],
                                    $birthday_check[2],
                                    $birthday_check[0]
                                );
                                if ($date_correct) {

                                    if ($birthday <= date('Y-m-d')) {

                                        if ($_POST['password'] == $_POST['confirm']) {
                                            $stmt_check = mysqli_prepare($link, "SELECT * FROM users WHERE login = ?");
                                            mysqli_stmt_bind_param($stmt_check, "s", $login);
                                            mysqli_stmt_execute($stmt_check);
                                            $result_check = mysqli_stmt_get_result($stmt_check);
                                            $user = mysqli_fetch_assoc($result_check);
                                            mysqli_stmt_close($stmt_check);

                                            $email_check = mysqli_prepare($link, "SELECT * FROM users WHERE email = ?");
                                            mysqli_stmt_bind_param($email_check, "s", $email);
                                            mysqli_stmt_execute($email_check);
                                            $check_result = mysqli_stmt_get_result($email_check);
                                            $user_email = mysqli_fetch_assoc($check_result);
                                            mysqli_stmt_close($email_check);
                                            if (!empty($user)) {
                                                $error_login = 'Логин уже занят';
                                            } elseif (!empty($user_email)) {
                                                $error_email = 'Электронный адрес уже занят';
                                            } else {
                                                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                                                $stmt_insert = mysqli_prepare($link, "INSERT INTO users SET login = ?, password = ?, email = ?, birthday = ?, name = ?, surname = ?, city = ?, patronymic = ?, role = ?");
                                                mysqli_stmt_bind_param($stmt_insert, "sssssssss", $login, $password, $email, $birthday, $name, $surname, $city, $patronymic, $role);

                                                $success = mysqli_stmt_execute($stmt_insert);
                                                if (!$success) {
                                                    $error_db = 'Не удалось сохранить данные, попробуйте еще раз. Ошибка: ' . mysqli_stmt_error($stmt_insert);
                                                }
                                                mysqli_stmt_close($stmt_insert);

                                                if ($success) {
                                                    $_SESSION['auth'] = true;
                                                    $_SESSION['id'] = mysqli_insert_id($link);
                                                    $_SESSION['login'] = $login;
                                                    $_SESSION['role'] = $role;


                                                    if ($role === 'Репетитор') {
                                                        $_SESSION['flash'] = 'Регистрация прошла успешно! Заполните анкету, чтобы появиться в списке репетиторов';
                                                        header('Location: /tutor-profile');
                                                        die();
                                                    } else {
                                                        $_SESSION['flash'] = 'Регистрация прошла успешно!';
                                                        header('Location: /');
                                                        die();
                                                    }
                                                }
                                            }
                                        } else {
                                            $error_password = 'Пароли не совпадают';
                                        }
                                    } else {
                                        $error_birthday = 'Проверьте дату рождения';
                                    }
                                } else {
                                    $error_birthday = 'Такой даты не существует';
                                }
                            } else {
                                $error_birthday = 'Дата введена некорректно';
                            }
                        } else {
                            $error_email = 'Некорректная электронная почта';
                        }
                    } else {
                        $error_password  = 'Пароль должен быть от 6 до 12 символов';
                    }
                } else {
                    $error_login = 'Логин может содержать только латинские буквы и цифры';
                }
            } else {
                $error_login = 'Логин должен быть от 4 до 10 символов';
            }
        } else {
            $error_role = 'Некорректная роль';
        }
    } else {
        if (empty($data['name'])) {
            $error_name = 'Вы не ввели свое имя';
        }
        if (empty($data['surname'])) {
            $error_surname = 'Вы не ввели свою фамилию';
        }
        if (empty($data['city'])) {
            $error_city = 'Укажите город';
        }
        if (empty($data['patronymic'])) {
            $error_patronymic = 'Вы не ввели свое отчество';
        }
        if (empty($data['login'])) {
            $error_login = 'Вы не ввели логин';
        }
        if (empty($_POST['password'])) {
            $error_password = 'Вы не ввели пароль';
        }
        if (empty($data['email'])) {
            $error_email = 'Вы не ввели электронную почту';
        }
        if (empty($data['birthday'])) {
            $error_birthday = 'Вы не указали свою дату рождения';
        }
        if (empty($_POST['confirm'])) {
            $error_confirm = 'Вы не подтвердили пароль';
        }
    }
}


if (!$success) {
    $content .= '<form action="" method="POST">';
    if ($error_db) {
        $content .= '<p>' . $error_db . '</p>';
    }

    if ($error_login) {
        $content .= '<p>' . $error_login . '</p>';
    }
    $content .= '<input name="login" placeholder="Введите ваш логин">';
    if ($error_password) {
        $content .= '<p>' . $error_password . '</p>';
    }
    $content .= '<input type="password" name="password" placeholder="Введтие ваш пароль">';
    if ($error_confirm) {
        $content .= '<p>' . $error_confirm . '</p>';
    }
    $content .= '<input type="password" name="confirm" placeholder="Подтвердите ваш пароль">';
    if ($error_birthday) {
        $content .= '<p>' . $error_birthday . '</p>';
    }
    $content .= '<input name="birthday" type="date" placeholder="Введите дату рождения">';
    if ($error_email) {
        $content .= '<p>' . $error_email . '</p>';
    }
    $content .= '<input name="email" placeholder="Введите ваш электронный адрес">';
    if ($error_name) {
        $content .= '<p>' . $error_name . '</p>';
    }
    $content .= '<input name="name" placeholder="Введите ваше имя">';
    if ($error_surname) {
        $content .= '<p>' . $error_surname . '</p>';
    }
    $content .= ' <input name="surname" placeholder="Введите вашу фамилию">';
    if ($error_patronymic) {
        $content .= '<p>' . $error_patronymic . '</p>';
    }
    $content .= '<input name="patronymic" placeholder="Введите ваше отчество">';
    if ($error_city) {
        $content .= '<p>' . $error_city . '</p>';
    }
    $content .= '<input name="city" placeholder="Введите город вашего проживания">';
}

if ($error_role) {
    $content .= '<p>' . $error_role . '</p>';
}


$content .= '<select name="role"><option>Репетитор</option><option>Клиент</option></select><br>';
$content .= '<input type="submit"><br>';
$content .= '</form> ';

return [
    'title' => 'Регистрация',
    'content' => $content,

];
