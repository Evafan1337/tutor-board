<?php

$flash_message = '';
if (isset($_SESSION['flash'])) {
    $flash_message = $_SESSION['flash'];
    unset($_SESSION['flash']);
}




$query = "SELECT tutors.*, users.name FROM tutors 
LEFT JOIN users ON tutors.user_id = users.id";
$res = mysqli_query($link, $query);
if (!$res) {
    die('Ошибка SQL: ' . mysqli_error($link));
}
$content = '';

if (($flash_message)) {
    $content .= $flash_message;
}
$content .= '<div class="tutor-list">';
while ($row = mysqli_fetch_assoc($res)) {
    $content .= '<div class="tutor-card">';
    $content .= '<a href="/tutor/' . $row['id'] . '">' . htmlspecialchars($row['name'], ENT_QUOTES) . '</a><br>';
    $content .= 'Предмет: ' . htmlspecialchars($row['subject'], ENT_QUOTES) . '<br>';
    $content .= 'Опыт: ' . htmlspecialchars($row['experience'], ENT_QUOTES) . '<br>';
    $content .= 'Номер телефона: '. htmlspecialchars($row['phone'], ENT_QUOTES) . '<br>';
    $content .= 'Местоположение: ' . htmlspecialchars($row['location'], ENT_QUOTES) . '<br>';
    $content .= 'Стоимость: '. htmlspecialchars($row['price'], ENT_QUOTES) . 'руб' . '<br>';
    $content .= 'Длительность: ' . htmlspecialchars($row['duration'], ENT_QUOTES) . '<br>';
    $content .= 'Образование: ' . htmlspecialchars($row['education'], ENT_QUOTES) . '<br>';
    $content .= 'О себе: ' . htmlspecialchars($row['about'], ENT_QUOTES) . '<br>';
    $content .= '</div>';
   }
$content .= '</div>'; 

return [
'title' => 'Репетиторы',
'content' => $content,

];

?>