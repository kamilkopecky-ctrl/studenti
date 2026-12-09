<?php
/** Otázky a odpovědi v kurzu (/studenti): studenti se ptají a lajkují, vyučující odpovídá a rozhoduje, co zůstane v kurzu natrvalo. */
final class CourseQa
{
    public const STATUSES = ['new', 'answered', 'hidden'];

    /** počet otázek viditelných všem (otevřené + trvale ponechané) */
    public static function publicCount(int $sid): int
    {
        return (int) Db::val("SELECT COUNT(*) FROM subject_questions WHERE subject_id = ? AND (status = 'new' OR (status = 'answered' AND pinned = 1))", [$sid]);
    }

    public static function newCount(int $sid): int
    {
        return (int) Db::val("SELECT COUNT(*) FROM subject_questions WHERE subject_id = ? AND status = 'new'", [$sid]);
    }

    /** seznam pro studenta (me = chat_user id) nebo pro admina */
    public static function list(int $sid, ?int $me, bool $admin = false): array
    {
        if ($admin) $rows = Db::all('SELECT * FROM subject_questions WHERE subject_id = ? ORDER BY (status = \'new\') DESC, votes DESC, id DESC', [$sid]);
        else $rows = Db::all("SELECT * FROM subject_questions WHERE subject_id = ? AND (status = 'new' OR (status = 'answered' AND pinned = 1) OR chat_user_id = ?) ORDER BY votes DESC, id DESC", [$sid, (int) $me]);
        $mine = [];
        if ($me && $rows) {
            $ids = implode(',', array_map(fn($r) => (int) $r['id'], $rows));
            foreach (Db::all("SELECT question_id FROM subject_qvotes WHERE chat_user_id = ? AND question_id IN ($ids)", [$me]) as $v) $mine[(int) $v['question_id']] = true;
        }
        return array_map(fn($r) => [
            'id' => (int) $r['id'], 'nick' => $r['nick'], 'text' => $r['text'], 'answer' => $r['answer'],
            'status' => $r['status'], 'pinned' => (bool) $r['pinned'], 'votes' => (int) $r['votes'],
            'created' => $r['created_at'], 'answered' => $r['answered_at'],
            'own' => $me && (int) $r['chat_user_id'] === $me, 'voted' => isset($mine[(int) $r['id']]),
        ], $rows);
    }

    public static function stats(int $sid): array
    {
        $r = Db::one("SELECT COUNT(*) total, SUM(status = 'answered') answered, SUM(status = 'new') open, SUM(status = 'hidden') hidden, SUM(status = 'answered' AND pinned = 1) pinned FROM subject_questions WHERE subject_id = ?", [$sid]);
        return array_map('intval', $r ?: []);
    }
}
