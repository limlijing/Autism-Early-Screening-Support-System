<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ScreeningSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Kategori Risiko (Risk Categories)
        $categories = [
            [
                'risk_label' => 'Low Risk',
                'min_score' => 0,
                'max_score' => 2,
                'recommendations' => 'Low risk for Autism Spectrum Disorder (ASD). Continue routine monitoring of your child development.',
            ],
            [
                'risk_label' => 'Moderate Risk',
                'min_score' => 3,
                'max_score' => 7,
                'recommendations' => ' Moderate risk. A follow-up M-CHAT-R/F interview is recommended, and you should discuss the results with a doctor or a child development specialist.',
            ],
            [
                'risk_label' => 'High Risk',
                'min_score' => 8,
                'max_score' => 20,
                'recommendations' => 'High risk. Please refer your child immediately to a paediatrician or a child development clinic for further diagnostic evaluation.',
            ],
        ];

        foreach ($categories as $category) {
            DB::table('risk_categories')->updateOrInsert(
                ['risk_label' => $category['risk_label']],
                array_merge($category, ['updated_at' => $now, 'created_at' => $now])
            );
        }

        // 2. 20 Soalan M-CHAT-R (Bahasa Melayu)
        $questions = [
            1  => 'Sekiranya anda menuding ke arah sesuatu di bilik, adakah anak anda memandang ke arahnya? (CONTOHNYA, sekiranya anda menuding ke arah mainan atau haiwan, adakah anak anda memandang ke arah mainan atau haiwan tersebut?)',
            2  => 'Pernahkah anda terfikir bahawa anak anda mungkin menghadapi masalah pendengaran?',
            3  => 'Adakah anak anda gemar berolok-olok sambil bermain? (CONTOHNYA, gemar berolok-olok minum dari cawan kosong, olok-olok bercakap melalui telefon atau olok-olok menyuapkan anak patung atau mainannya?)',
            4  => 'Adakah anak anda gemar memanjat? (CONTOHNYA, perabot, peralatan taman permainan, atau tangga)',
            5  => 'Adakah anak anda gemar menggerakkan jarinya pada mata dengan cara yang pelik? (CONTOHNYA, kerap menggerak-gerakkan jari dekat pada matanya?)',
            6  => 'Adakah anak anda meminta sesuatu dengan menuding satu jari sahaja? (CONTOHNYA, menuding ke arah makanan atau mainan yang tidak dapat dicapainya?)',
            7  => 'Adakah anak anda menuding dengan satu jari sahaja apabila menunjuk ke arah sesuatu yang menarik minatnya? (CONTOHNYA, apabila menunjuk ke arah kapal terbang di langit atau lori di jalan raya)',
            8  => 'Adakah anak anda berminat dengan kanak-kanak lain? (CONTOHNYA, adakah anak anda memerhati, senyum atau menuju ke arah kanak-kanak lain?)',
            9  => 'Adakah anak anda gemar menunjukkan sesuatu dengan membawa dan menunjukkannya kepada anda - bukan untuk meminta bantuan, tetapi sekadar ingin berkongsi? (CONTOHNYA, bunga, anak patung atau mainan)',
            10 => 'Adakah anak anda bertindak balas apabila namanya dipanggil? (CONTOHNYA, adakah dia mendongak, mengomel atau berhenti melakukan sesuatu apabila namanya dipanggil?)',
            11 => 'Adakah anak anda membalas senyuman anda?',
            12 => 'Adakah anak anda terganggu dengan bunyi bising di rumah? (CONTOHNYA, adakah dia menjerit atau menangis apabila mendengar bunyi penyedut vakum atau muzik yang kuat?)',
            13 => 'Adakah anak anda mampu berjalan?',
            14 => 'Adakah anak anda memerhatikan anda sewaktu anda bercakap serta bermain dengannya atau memakaikannya baju?',
            15 => 'Adakah anak anda cuba meniru perbuatan anda? (CONTOHNYA, melambai, bertepuk atau membuat sebarang bunyi?)',
            16 => 'Apabila anda berpaling ke arah sesuatu, adakah anak anda turut berpaling sama?',
            17 => 'Adakah anak anda cuba menarik perhatian anda untuk melihat ke arahnya? (CONTOHNYA, adakah dia melihat ke arah anda untuk mendapatkan pujian, atau berkata "tengoklah, ibu/ayah"?)',
            18 => 'Adakah anak anda berupaya memahami arahan anda? (CONTOHNYA, tanpa anda menuding jari, dapatkah dia memahami arahan seperti "letakkan buku di atas kerusi" atau "ambilkan ibu/ayah selimut itu"?)',
            19 => 'Apabila berdepan dengan sesuatu yang baharu, adakah anak anda melihat ke arah anda untuk melihat reaksi anda? (CONTOHNYA, apabila dia mendengar bunyi yang pelik atau melihat mainan baharu, adakah dia akan merenung wajah anda?)',
            20 => 'Adakah anak anda gemar pada aktiviti-aktiviti yang melibatkan pergerakan? (CONTOHNYA, diayun atau dibuai sambil dipangku?)',
        ];

        $adminId = DB::table('users')->value('user_id');

        foreach ($questions as $number => $text) {
            DB::table('screening_questions')->updateOrInsert(
                ['question_number' => $number],
                [
                    'question_text' => $text,
                    'is_active' => 1,
                    'maintained_by' => $adminId,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
