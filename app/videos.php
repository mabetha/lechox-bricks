<?php
declare(strict_types=1);

function youtubeVideo(string $url): array
{
    $parts = parse_url($url);
    $host = strtolower($parts['host'] ?? '');
    $path = rtrim($parts['path'] ?? '', '/');
    $id = '';
    $short = false;
    if (in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true)
        && !isset($parts['user']) && !isset($parts['port'])) {
        if ($host === 'youtu.be') {
            $id = substr($path, 1);
        } elseif (in_array($host, ['youtube.com','www.youtube.com','m.youtube.com'], true)) {
            if ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? '';
            } elseif (preg_match('~^/(shorts|embed)/([^/]+)$~D', $path, $match)) {
                $short = $match[1] === 'shorts';
                $id = $match[2];
            }
        }
    }
    if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) {
        throw new DomainException('Enter a YouTube video or Shorts link, including https://.');
    }
    return [$id, $short];
}

function videoLink(array $video): string
{
    return ($video['is_short'] ? 'https://youtube.com/shorts/' : 'https://youtu.be/') . $video['youtube_id'];
}

function publishedVideos(PDO $db): array
{
    return $db->query('SELECT youtube_id,title,is_short FROM site_videos WHERE published=1 ORDER BY position,id')->fetchAll();
}

function manageVideo(PDO $db, string $action, array $data): string
{
    $id = $data['video_id'] ?? null;
    if ($id !== null || $action === 'delete_video') {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$id) throw new DomainException('Invalid video.');
        $row = query($db, 'SELECT title FROM site_videos WHERE id=? FOR UPDATE', [$id])->fetch();
        if (!$row) throw new DomainException('Video no longer available.');
        if ($action === 'delete_video') {
            query($db, 'DELETE FROM site_videos WHERE id=?', [$id]);
            return $row['title'];
        }
    }
    [$key, $short] = youtubeVideo(field($data, 'url', 2048));
    $title = field($data, 'title');
    $position = filter_var($data['position'] ?? null, FILTER_VALIDATE_INT,
        ['options'=>['min_range'=>0, 'max_range'=>9999]]);
    if ($position === false) throw new DomainException('Enter a position from 0 to 9999.');
    $published = ($data['published'] ?? '') === '1';
    $values = [$key, $title, (int)$short, $position, (int)$published];
    try {
        if ($id === null) {
            query($db, 'INSERT INTO site_videos(youtube_id,title,is_short,position,published) VALUES(?,?,?,?,?)', $values);
        } else {
            query($db, 'UPDATE site_videos SET youtube_id=?,title=?,is_short=?,position=?,published=? WHERE id=?', [...$values,$id]);
        }
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062) throw new DomainException('This video is already listed.');
        throw $error;
    }
    return ($published ? 'Published' : 'Hidden') . " · $title ($key)";
}
