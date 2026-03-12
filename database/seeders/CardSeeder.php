<?php

namespace Database\Seeders;

use App\Models\Card;
use Illuminate\Database\Seeder;

class CardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cards = [
            [
                'name' => 'พระวิษณุ',
                'description' => 'พระวิษณุ เทพเจ้าแห่งการรักษาและความเมตตา หนึ่งในตรีมูรติผู้ยิ่งใหญ่ ทรงมีพระวรกายสีน้ำเงินเข้ม และทรงถือจักร สังข์ ตรีศูล และดอกบัว',
                'image_path' => 'Default_A_cheerful_chibi_anime_style_Vishnu_his_body_colored_i_3 (1).jpg',
                'rarity' => 'legendary',
                'rarity_weight' => 3,
            ],
            [
                'name' => 'พระอินทร์',
                'description' => 'พระอินทร์ ราชาแห่งเทวดา ผู้ปกครองสวรรค์ชั้นดาวดึงส์ ทรงเป็นเทพแห่งสายฟ้าและฝน มีพระวรกายสีเขียวและทรงถือวัชระ',
                'image_path' => 'Default_A_chibistyle_Lord_Indra_with_vibrant_green_skin_a_misc_0.jpg',
                'rarity' => 'epic',
                'rarity_weight' => 12,
            ],
            [
                'name' => 'พระพรหม',
                'description' => 'พระพรหม เทพเจ้าแห่งการสร้างสรรค์ หนึ่งในตรีมูรติ ทรงมี 4 พักตร์ สวมชุดสีขาว และทรงถือคัมภีร์พระเวท',
                'image_path' => 'Default_a_chibi_anime_style_illustration_of_Brahma_wearing_whi_1.jpg',
                'rarity' => 'legendary',
                'rarity_weight' => 3,
            ],
            [
                'name' => 'พระแม่กาลี',
                'description' => 'พระแม่กาลี เทวีแห่งกาลเวลาและการทำลายล้าง ทรงเป็นปางหนึ่งของพระแม่อุมา มีสีผิวเข้ม สวมพวงมาลัยกะโหลก เป็นสัญลักษณ์แห่งพลังและการปกป้อง',
                'image_path' => 'Default_A_cute_cartoon_Kali_the_goddess_of_time_chibi_characte_1.jpg',
                'rarity' => 'epic',
                'rarity_weight' => 12,
            ],
            [
                'name' => 'พระศิวะ',
                'description' => 'พระศิวะ มหาเทพแห่งการทำลายและการเริ่มต้นใหม่ หนึ่งในตรีมูรติ ทรงถือตรีศูล มีพระจันทร์เสี้ยวบนพระเศียรและมีงูพันรอบพระศอ',
                'image_path' => 'Default_A_mesmerizingly_enchanting_portrayal_of_Shiva_the_Hind_2.jpg',
                'rarity' => 'legendary',
                'rarity_weight' => 3,
            ],
            [
                'name' => 'พระพิฆเนศ',
                'description' => 'พระพิฆเนศ เทพเจ้าแห่งความสำเร็จและการขจัดอุปสรรค มีเศียรเป็นช้าง เป็นโอรสของพระศิวะและพระแม่อุมา ทรงสวมแว่นตาและอ่านหนังสือ',
                'image_path' => 'Default_Baby_Ganesha_wearing_oversized_spectacles_reading_a_gi_0.jpg',
                'rarity' => 'rare',
                'rarity_weight' => 25,
            ],
        ];

        foreach ($cards as $card) {
            Card::firstOrCreate(
                ['name' => $card['name']],
                $card
            );
        }

        $this->command->info('Created ' . count($cards) . ' cards successfully!');
    }
}
