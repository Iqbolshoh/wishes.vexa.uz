<?php
declare(strict_types=1);

final class Predictions
{
    private const LIST = [
        ['text' => '2027-yilda kutilmagan katta daromad va yangi imkoniyatlar eshigi ochiladi! Qo‘rqmay harakat qiling.', 'word' => 'Baraka'],
        ['text' => 'Bu yil siz orzu qilgan sayohat nihoyat amalga oshadi. Chamadon tayyorlayvering!', 'word' => 'Sayohat'],
        ['text' => '2027-yilda eng sodiq do‘stlar va samimiy insonlar atrofingizda jam bo‘ladi.', 'word' => 'Mehr'],
        ['text' => 'Mart oyidan boshlab ishingizda va o‘qishingizda katta ko‘tarilish kutmoqda!', 'word' => 'Yuksalish'],
        ['text' => 'Bu yil hayotingizdagi eng shirin va unutilmas xabar aynan bahorda keladi.', 'word' => 'Quvonch'],
        ['text' => '2027-yilda boshlagan har bir loyihangiz kutilganidan 2 barobar ko‘p natija beradi.', 'word' => 'Omad'],
        ['text' => 'Yangi yilda sog‘lig‘ingiz mustahkam, kayfiyatingiz esa har doim bayramona bo‘ladi!', 'word' => 'Quvvat'],
        ['text' => 'Yaqin oylarda sizni hayratda qoldiradigan kutilmagan sovg‘a olasiz!', 'word' => 'Syurpriz'],
        ['text' => '2027-yil — qat’iyatli qarorlar yili. Eski ikkilanishlarni ortda qoldirasiz va g‘alaba qozonasiz.', 'word' => 'G‘alaba'],
        ['text' => 'Uyingizdan kulgi, dasturxoningizdan to‘kinlik arimaydigan yil bo‘ladi!', 'word' => 'Fayz'],
        ['text' => 'Bu yil tasodifiy tanishuv hayotingizni yaxshi tomonga o‘zgartirib yuboradi.', 'word' => 'Taqdir'],
        ['text' => 'Yozga borib uzoq vaqtdan beri yig‘ilib kelgan maqsadingizga albatta yetasiz!', 'word' => 'Zafar'],
        ['text' => '2027-yilda ijodkorlik va yangi g‘oyalar sizga katta shuhrat va daromad keltiradi.', 'word' => 'Ilhom'],
        ['text' => 'Qalb xotirjamligi va oilaviy baxt bu yil sizning eng katta boyligingiz bo‘ladi.', 'word' => 'Xotirjamlik'],
        ['text' => 'Yangi yilda eski qarz va tashvishlardan butunlay qutulib, yengil nafas olasiz.', 'word' => 'Ozodlik'],
        ['text' => '2027-yilda telefon ekraningizga faqat yaxshi yangiliklar va tabriklar keladi!', 'word' => 'Xushxabar'],
        ['text' => 'Kuz faslida katta xarid yoki orzu qilingan yangilik sizni xursand qiladi.', 'word' => 'Yutuq'],
        ['text' => 'Atrofingizdagilar sizning mehnatsevarligingizni munosib baholaydigan yil keldi!', 'word' => 'E’tirof'],
        ['text' => '2027-yil sizga yangi kasb, yangi bilim va yuqori daromad olib keladi.', 'word' => 'Rivoj'],
        ['text' => 'Yangi yil kechasida qilgan eng samimiy tilagingiz bu yil albatta ijobat bo‘ladi!', 'word' => 'Mo‘jiza'],
    ];

    public static function draw(PDO $pdo, array $user): array
    {
        $today = date('Y-m-d');
        $tid = (int)$user['telegram_id'];

        if (($user['last_prediction_date'] ?? '') === $today && !empty($user['last_prediction_text'])) {
            return [
                'already_opened' => true,
                'text' => $user['last_prediction_text'],
                'word' => $user['last_prediction_word'] ?: 'Omad',
                'date' => $today,
            ];
        }

        $pick = self::LIST[random_int(0, count(self::LIST) - 1)];
        $now = date('Y-m-d H:i:s');

        $pdo->prepare("
            UPDATE users
            SET last_prediction_date = :d,
                last_prediction_text = :txt,
                last_prediction_word = :w
            WHERE telegram_id = :tid
        ")->execute([
            ':d' => $today,
            ':txt' => $pick['text'],
            ':w' => $pick['word'],
            ':tid' => $tid,
        ]);

        $pdo->prepare("
            INSERT INTO predictions (telegram_id, prediction_text, lucky_word, created_at)
            VALUES (:tid, :txt, :w, :now)
        ")->execute([
            ':tid' => $tid,
            ':txt' => $pick['text'],
            ':w' => $pick['word'],
            ':now' => $now,
        ]);

        Auth::invalidateUser($tid);

        return [
            'already_opened' => false,
            'text' => $pick['text'],
            'word' => $pick['word'],
            'date' => $today,
        ];
    }
}
