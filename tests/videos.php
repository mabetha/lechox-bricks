<?php
declare(strict_types=1);
$original = publishedVideos($db);
check(array_column($original, 'youtube_id') === ['YA39P3Ya07M','dNhYUfghuC8','mlMtN94vsUY'], 'Initial homepage videos');
$clip = ['title'=>'Test & demo', 'url'=>'https://www.youtube.com/shorts/0123456789_?si=abc','position'=>'0','published'=>'1'];
foreach ([$managerUser,$supervisor] as $actor) {
    reject(fn()=>record($db,$actor,'save_video',$clip));
    reject(fn()=>record($db,$actor,'delete_video',['video_id'=>1]));
}
reject(fn()=>record($db,$admin,'save_video',['url'=>'https://youtube.com.example.org/watch?v=0123456789_']+$clip));
reject(fn()=>record($db,$admin,'save_video',['url'=>'https://youtu.be/YA39P3Ya07M']+$clip));
record($db,$admin,'save_video',$clip);
$first = publishedVideos($db)[0];
check($first['youtube_id']==='0123456789_' && $first['is_short'], 'Published Short appears first');
$id = $db->query("SELECT id FROM site_videos WHERE youtube_id='0123456789_'")->fetchColumn();
$edit = ['video_id'=>$id,'url'=>'https://www.youtube.com/watch?v=0123456789_','published'=>'0']+$clip;
record($db,$admin,'save_video',$edit);
check(publishedVideos($db)===$original, 'Unpublished video stays private');
record($db,$admin,'delete_video',$edit);
reject(fn()=>record($db,$admin,'delete_video',$edit));
