<?php
declare(strict_types=1);

final class Predictions
{
    private const LIST = [
        ['text' => '2027-yilda kutilmagan katta daromad va yangi imkoniyatlar eşigi oçiladi! Qörqmay harakat qiling.', 'word' => 'Baraka'],
        ['text' => 'Bu yil siz orzu qilgan sayohat nihoyat amalga oşadi. Çamadon tayyorlayvering!', 'word' => 'Sayohat'],
        ['text' => '2027-yilda eng sodiq döstlar va samimiy insonlar atrofingizda jam böladi.', 'word' => 'Mehr'],
        ['text' => 'Mart oyidan boşlab işingizda va öqişingizda katta kötariliş kutmoqda!', 'word' => 'Yuksaliş'],
        ['text' => 'Bu yil hayotingizdagi eng şirin va unutilmas xabar aynan bahorda keladi.', 'word' => 'Quvonç'],
        ['text' => '2027-yilda boşlagan har bir loyihangiz kutilganidan 2 barobar köp natija beradi.', 'word' => 'Omad'],
        ['text' => 'Yangi yilda soğliğingiz mustahkam, kayfiyatingiz esa har doim bayramona böladi!', 'word' => 'Quvvat'],
        ['text' => 'Yaqin oylarda sizni hayratda qoldiradigan kutilmagan sovğa olasiz!', 'word' => 'Syurpriz'],
        ['text' => '2027-yil — qat’iyatli qarorlar yili. Eski ikkilanişlarni ortda qoldirasiz va ğalaba qozonasiz.', 'word' => 'Ğalaba'],
        ['text' => 'Uyingizdan kulgi, dasturxoningizdan tökinlik arimaydigan yil böladi!', 'word' => 'Fayz'],
        ['text' => 'Bu yil tasodifiy tanişuv hayotingizni yaxşi tomonga özgartirib yuboradi.', 'word' => 'Taqdir'],
        ['text' => 'Yozga borib uzoq vaqtdan beri yiğilib kelgan maqsadingizga albatta yetasiz!', 'word' => 'Zafar'],
        ['text' => '2027-yilda ijodkorlik va yangi ğoyalar sizga katta şuhrat va daromad keltiradi.', 'word' => 'Ilhom'],
        ['text' => 'Qalb xotirjamligi va oilaviy baxt bu yil sizning eng katta boyligingiz böladi.', 'word' => 'Xotirjamlik'],
        ['text' => 'Yangi yilda eski qarz va taşvişlardan butunlay qutulib, yengil nafas olasiz.', 'word' => 'Ozodlik'],
        ['text' => '2027-yilda telefon ekraningizga faqat yaxşi yangiliklar va tabriklar keladi!', 'word' => 'Xuşxabar'],
        ['text' => 'Kuz faslida katta xarid yoki orzu qilingan yangilik sizni xursand qiladi.', 'word' => 'Yutuq'],
        ['text' => 'Atrofingizdagilar sizning mehnatsevarligingizni munosib baholaydigan yil keldi!', 'word' => 'E’tirof'],
        ['text' => '2027-yil sizga yangi kasb, yangi bilim va yuqori daromad olib keladi.', 'word' => 'Rivoj'],
        ['text' => 'Yangi yil keçasida qilgan eng samimiy tilagingiz bu yil albatta ijobat böladi!', 'word' => 'Möjiza'],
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
