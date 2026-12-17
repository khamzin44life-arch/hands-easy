<?php
$studio = $config['studio'];
$kind = field($method === 'POST' ? $_POST : $_GET, 'kind', 'class');
if (!isset($kinds[$kind])) {
    $kind = 'class';
}
$bookingData = $method === 'POST' ? $_POST : $_GET;
$mode = field($method === 'POST' ? $_POST : $_GET, $method === 'POST' ? 'action' : 'mode') === 'register' ? 'register' : 'login';
$search = field($_GET, 'q');
$searchResults = [];
if ($view === 'search' && validLength($search, 1, 100)) {
    $searchPattern = '/' . preg_quote($search, '/') . '/iu';
    foreach (['about' => 'about', 'events' => 'events', 'gifts' => 'gifts', 'contacts' => 'help', 'home' => 'news'] as $page => $section) {
        foreach ($content[$section] as $i => [$heading, $summary]) {
            if (preg_match($searchPattern, $pages[$page] . ' ' . $heading . ' ' . $summary)) {
                $searchResults[] = [$heading, $summary, linkTo($page) . '#' . $section . '-' . ($i + 1), $pages[$page]];
            }
        }
    }
    foreach ($content['workshops'] as $slug => [$name, , , $description]) {
        if (preg_match($searchPattern, $name . ' ' . $description)) {
            $searchResults[] = [$name, $description, linkTo('workshops') . '#' . $slug, 'Мастер-классы'];
        }
    }
}
$socials = ['telegram' => ['Telegram', 'ТГ'], 'vk' => ['ВКонтакте', 'ВК']];
$socialLinks = array_intersect_key(array_filter($studio), $socials);
?>
<!doctype html>
<html lang="ru" data-access="off">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pages[$view]) ?> · Hands Easy</title>
    <link rel="stylesheet" href="./assets/style.css">
    <script src="./assets/site.js" defer></script>
</head>
<body>
<a class="skip" href="#main">К содержанию</a>
<header class="header">
    <div class="shell top">
        <a class="brand" href="<?= h(linkTo('home')) ?>" aria-label="Hands Easy — главная"><span class="brand-mark" aria-hidden="true">✷</span> Hands Easy</a>
        <div class="tools">
            <button type="button" class="access" id="access" aria-pressed="false">Версия для слабовидящих</button>
            <a class="account" href="<?= h(linkTo('account')) ?>">Личный кабинет</a>
            <a class="button small header-booking" href="<?= h(linkTo('booking')) ?>">Записаться</a>
        </div>
    </div>
    <div class="nav-wrap">
        <div class="shell nav-inner">
            <nav aria-label="Главное меню">
                <?php foreach (array_slice($pages, 0, 6, true) as $page => $title): ?>
                    <a href="<?= h(linkTo($page)) ?>"<?= $view === $page ? ' aria-current="page"' : '' ?>><?= h($title) ?></a>
                <?php endforeach; ?>
            </nav>
            <form class="site-search" action="./index.php" method="get" role="search">
                <input type="hidden" name="view" value="search">
                <input type="search" name="q" aria-label="Поиск по сайту" placeholder="Поиск по сайту" maxlength="100" value="<?= h($search) ?>">
                <button aria-label="Найти" type="submit"><span aria-hidden="true">⌕</span></button>
            </form>
        </div>
    </div>
</header>
<main id="main">
    <?php if ($view === 'home'): ?>
        <section class="shell hero">
            <div class="hero-copy">
                <p class="eyebrow">Арт-студия в Москве</p>
                <h1>Творчество<br>своими руками<span>.</span></h1>
                <p class="intro">Гончарный круг, роспись керамики, ручная лепка, живопись и свечи. Выберите занятие и приходите в мастерскую.</p>
                <div class="actions">
                    <a class="button" href="<?= h(linkTo('workshops')) ?>">Выбрать мастер-класс</a>
                    <a class="text-link" href="<?= h(linkTo('events')) ?>">Организовать праздник</a>
                </div>
            </div>
            <div class="hero-photo">
                <img src="./assets/hero.png" alt="Руки мастера формуют глиняную чашу на гончарном круге" fetchpriority="high">
            </div>
        </section>
        <section class="shell section">
            <h2>Мастер-классы</h2>
            <div class="cards">
                <?php foreach ($content['workshops'] as $slug => [$name, $time]): ?>
                    <a class="tile" href="<?= h(linkTo('workshops') . '#' . $slug) ?>">
                        <span class="photo sheet-<?= h($slug) ?>" aria-hidden="true"></span>
                        <span><?= h($name) ?></span><small><?= h($time) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="shell banner">
            <div><h2>Сертификат в подарок</h2><p>На мастер-класс, на сумму или на двоих.</p></div>
            <a class="button light" href="<?= h(linkTo('gifts')) ?>">Посмотреть варианты</a>
        </section>
        <section class="shell section news"><h2>Новости студии</h2><?php showEntries($content['news'], 'news'); ?></section>
    <?php else: ?>
        <section class="shell inner">
            <h1><?= h($pages[$view]) ?></h1>
            <?php if ($notice !== ''): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif; ?>
            <?php if ($error !== ''): ?><p class="notice error" role="alert"><?= h($error) ?></p><?php endif; ?>

            <?php if ($view === 'workshops'): ?>
                <p class="intro">Выберите мастер-класс и оставьте заявку на удобную дату. Для первого занятия опыт не нужен.</p>
                <div class="workshop-grid">
                    <?php foreach ($content['workshops'] as $slug => [$name, $time, $price, $description]): ?>
                        <article class="workshop" id="<?= h($slug) ?>">
                            <div class="photo sheet-<?= h($slug) ?>" aria-hidden="true"></div>
                            <div><h2><?= h($name) ?></h2><p class="meta"><?= h($time) ?> · <?= h($price) ?></p><p><?= h($description) ?></p>
                            <a class="button small" href="<?= h(linkTo('booking', ['course' => $slug])) ?>">Записаться</a></div>
                        </article>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($view === 'about'): ?>
                <div class="split">
                    <div><p class="intro">Hands Easy — арт-студия для занятий с глиной, красками и воском.</p>
                    <?php showEntries($content['about'], 'about'); ?></div>
                    <img class="side-photo" src="./assets/hero.png" alt="Работа за гончарным кругом">
                </div>

            <?php elseif ($view === 'events' || $view === 'gifts'): ?>
                <?php $isEvent = $view === 'events'; ?>
                <div class="split">
                    <div>
                        <p class="intro"><?= $isEvent ? 'Подберите творческое занятие для вашей компании.' : 'Выберите, какое занятие подарить, или оставьте выбор получателю.' ?></p>
                        <?php showEntries($content[$view], $view); ?>
                        <a class="button" href="<?= h(linkTo('booking', ['kind' => $isEvent ? 'event' : 'gift'])) ?>">Оставить заявку</a>
                    </div>
                    <div class="photo sheet-<?= $isEvent ? 'art' : 'gift' ?>" role="img" aria-label="<?= $isEvent ? 'Картина и кисти на столе студии' : 'Подарочная упаковка с лентой' ?>"></div>
                </div>

            <?php elseif ($view === 'contacts'): ?>
                <div class="split">
                    <div>
                        <h2>Как связаться</h2>
                        <dl class="contacts">
                            <dt>Где мы</dt><dd><?= h($studio['address'] ?: 'Москва') ?></dd>
                            <?php if ($studio['phone'] !== ''): ?>
                                <dt>Телефон</dt><dd><a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $studio['phone'])) ?>"><?= h($studio['phone']) ?></a></dd>
                            <?php endif; ?>
                            <?php if ($studio['email'] !== ''): ?>
                                <dt>Электронная почта</dt><dd><a href="mailto:<?= h($studio['email']) ?>"><?= h($studio['email']) ?></a></dd>
                            <?php endif; ?>
                            <dt>График</dt><dd>По предварительной записи</dd>
                        </dl>
                        <a class="button" href="<?= h(linkTo('booking')) ?>">Перейти к записи</a>
                    </div>
                    <div><h2>Перед посещением</h2><?php showEntries($content['help'], 'help'); ?></div>
                </div>

            <?php elseif ($view === 'booking'): ?>
                <nav class="tabs" aria-label="Вид заявки">
                    <?php foreach ($kinds as $id => $title): ?>
                        <a href="<?= h(linkTo('booking', ['kind' => $id])) ?>"<?= $kind === $id ? ' aria-current="page"' : '' ?>><?= h($title) ?></a>
                    <?php endforeach; ?>
                </nav>
                <form class="panel form" method="post" action="<?= h(linkTo('booking', ['kind' => $kind])) ?>">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="booking">
                    <input type="hidden" name="kind" value="<?= h($kind) ?>">
                    <?php if (!$member): ?>
                        <p>Чтобы видеть заявку и переписку в личном кабинете, <a href="<?= h(linkTo('account')) ?>">войдите перед записью</a>.</p>
                        <label>Имя<input name="name" autocomplete="name" maxlength="100" required value="<?= h(field($_POST, 'name')) ?>"></label>
                        <label>Почта<input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= h(field($_POST, 'email')) ?>"></label>
                    <?php endif; ?>
                    <?php if ($kind === 'class'): ?>
                        <label>Мастер-класс<select name="course" required><option value="">Выберите занятие</option>
                            <?php foreach ($content['workshops'] as $slug => [$name]): ?>
                                <option value="<?= h($slug) ?>"<?= field($bookingData, 'course') === $slug ? ' selected' : '' ?>><?= h($name) ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    <?php else: ?>
                        <?php $options = $kind === 'event' ? $content['events'] : array_slice($content['gifts'], 0, 3); ?>
                        <label><?= $kind === 'event' ? 'Формат праздника' : 'Вид сертификата' ?><select name="<?= h($kind) ?>" required>
                            <?php foreach ($options as [$option]): ?>
                                <option<?= field($_POST, $kind) === $option ? ' selected' : '' ?>><?= h($option) ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    <?php endif; ?>
                    <?php if ($kind !== 'gift'): ?>
                        <label>Желаемая дата<input type="date" name="date" value="<?= h(field($_POST, 'date')) ?>"></label>
                    <?php endif; ?>
                    <?php if ($kind === 'event'): ?>
                        <label>Количество гостей<input type="number" name="guests" min="1" max="50" required value="<?= h(field($_POST, 'guests')) ?>"></label>
                    <?php endif; ?>
                    <label>Комментарий<textarea name="comment" rows="3" maxlength="1000"><?= h(field($_POST, 'comment')) ?></textarea></label>
                    <button class="button" type="submit">Отправить заявку</button>
                </form>

            <?php elseif ($view === 'account' && !$member): ?>
                <nav class="tabs" aria-label="Вход и регистрация">
                    <a href="<?= h(linkTo('account')) ?>"<?= $mode === 'login' ? ' aria-current="page"' : '' ?>>Вход</a>
                    <a href="<?= h(linkTo('account', ['mode' => 'register'])) ?>"<?= $mode === 'register' ? ' aria-current="page"' : '' ?>>Регистрация</a>
                </nav>
                <form class="panel form" method="post" action="<?= h(linkTo('account')) ?>">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="<?= h($mode) ?>">
                    <?php if ($mode === 'register'): ?>
                        <label>Имя<input name="name" autocomplete="name" maxlength="100" required value="<?= h(field($_POST, 'name')) ?>"></label>
                    <?php endif; ?>
                    <label>Почта<input name="email" type="email" autocomplete="username" maxlength="190" required value="<?= h(field($_POST, 'email')) ?>"></label>
                    <label>Пароль<input name="password" type="password" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>" <?= $mode === 'register' ? 'minlength="8" ' : '' ?>maxlength="72" required></label>
                    <button class="button" type="submit"><?= $mode === 'register' ? 'Создать аккаунт' : 'Войти' ?></button>
                </form>

            <?php elseif ($view === 'account'): ?>
                <div class="account-head">
                    <p><?= h($member['name']) ?> · <?= $member['role'] === 'staff' ? 'Сотрудник' : 'Клиент' ?></p>
                    <form method="post" action="<?= h(linkTo('account')) ?>">
                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                        <button class="plain" name="action" value="logout">Выйти</button>
                    </form>
                </div>
                <?php if ($thread): ?>
                    <div class="panel thread">
                        <h2><?= h($thread['subject']) ?></h2>
                        <p><strong><?= h($thread['name']) ?></strong> · <?= h($thread['email']) ?></p>
                        <?php if ($thread['preferred_date']): ?><p>Желаемая дата · <?= h($thread['preferred_date']) ?></p><?php endif; ?>
                        <?php if ($thread['guests']): ?><p>Гостей · <?= h($thread['guests']) ?></p><?php endif; ?>
                        <?php if ($thread['comment'] !== ''): ?><p><?= nl2br(h($thread['comment'])) ?></p><?php endif; ?>
                        <h3>Сообщения</h3>
                        <?php if (!$messages): ?><p>Пока сообщений нет.</p><?php endif; ?>
                        <?php foreach ($messages as $message): ?>
                            <article><strong><?= h($message['name']) ?></strong><p><?= nl2br(h($message['body'])) ?></p></article>
                        <?php endforeach; ?>
                        <?php if ($thread['user_id']): ?>
                            <form class="form" method="post" action="<?= h(linkTo('account', ['request' => $thread['id']])) ?>">
                                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                                <input type="hidden" name="request" value="<?= h($thread['id']) ?>">
                                <label>Сообщение<textarea name="body" maxlength="1500" rows="3" required><?= h(field($_POST, 'body')) ?></textarea></label>
                                <button class="button small" name="action" value="message">Отправить</button>
                            </form>
                        <?php else: ?>
                            <p>Гостевая заявка. Для ответа используйте указанную почту.</p>
                        <?php endif; ?>
                        <a href="<?= h(linkTo('account')) ?>">Вернуться к заявкам</a>
                    </div>
                <?php else: ?>
                    <h2><?= $member['role'] === 'staff' ? 'Все заявки' : 'Мои заявки' ?></h2>
                    <?php if (!$requests): ?><p>Заявок пока нет.</p><?php endif; ?>
                    <ul class="results">
                        <?php foreach ($requests as $request): ?>
                            <li><a href="<?= h(linkTo('account', ['request' => $request['id']])) ?>">
                                <?= h($request['subject']) ?> <small>№ <?= h($request['id']) ?> · <?= h($request['created_at']) ?></small>
                            </a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

            <?php elseif ($view === 'search'): ?>
                <?php if ($search === ''): ?><p>Введите название занятия или услуги в строку поиска.</p>
                <?php elseif (!$searchResults): ?><p>По запросу «<?= h($search) ?>» совпадений нет.</p>
                <?php else: ?>
                    <p>Найдено по запросу «<?= h($search) ?>» · <?= count($searchResults) ?></p>
                    <ul class="results"><?php foreach ($searchResults as [$name, $summary, $url, $section]): ?>
                        <li><a href="<?= h($url) ?>"><?= h($name) ?></a><small><?= h($section) ?></small><p><?= h($summary) ?></p></li>
                    <?php endforeach; ?></ul>
                <?php endif; ?>

            <?php elseif ($view === 'sitemap'): ?>
                <ul class="results"><?php foreach (array_slice($pages, 0, 9, true) as $page => $title): ?>
                    <li><a href="<?= h(linkTo($page)) ?>"><?= h($title) ?></a></li>
                <?php endforeach; ?></ul>

            <?php elseif ($view === '404'): ?>
                <p>Проверьте адрес или выберите раздел в меню.</p>
                <a class="button" href="<?= h(linkTo('home')) ?>">На главную</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<footer class="footer">
    <div class="shell footer-inner">
        <a class="brand" href="<?= h(linkTo('home')) ?>">Hands Easy</a>
        <a href="<?= h(linkTo('sitemap')) ?>">Карта сайта</a>
        <?php if ($socialLinks): ?>
            <nav class="socials" aria-label="Социальные сети">
                <?php foreach ($socialLinks as $key => $url): ?>
                    <?php [$name, $icon] = $socials[$key]; ?>
                    <a href="<?= h($url) ?>" aria-label="<?= h($name) ?>"><?= h($icon) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</footer>
</body>
</html>
