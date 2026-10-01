<?php

use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contrôle des entrées le jour J :
     * - chaque invité a un code d'entrée (contenu de son QR code), distinct du
     *   jeton de son invitation : photographier le QR ne permet pas de modifier
     *   sa réponse ;
     * - chaque mariage a un lien « Accueil » secret protégé par un code PIN.
     */
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $code = $table->char('checkin_code', 12)->nullable()->unique()->after('token');
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $code->charset('ascii')->collation('ascii_bin');
            }
            $table->timestamp('checked_in_at')->nullable()->after('invitation_opened_at');
            // Personnes effectivement entrées (invité + accompagnants présents).
            $table->unsignedTinyInteger('checked_in_people')->nullable()->after('checked_in_at');
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->char('checkin_key', 24)->nullable()->unique()->after('slug');
            // Code PIN chiffré (cast « encrypted ») : le couple doit pouvoir le relire.
            $table->text('checkin_pin')->nullable()->after('checkin_key');
        });

        // Données existantes : attribuer codes, clés et PIN.
        foreach (DB::table('guests')->whereNull('checkin_code')->pluck('id') as $id) {
            DB::table('guests')->where('id', $id)->update(['checkin_code' => Guest::generateCheckinCode()]);
        }
        foreach (DB::table('weddings')->whereNull('checkin_key')->pluck('id') as $id) {
            DB::table('weddings')->where('id', $id)->update([
                'checkin_key' => Wedding::generateCheckinKey(),
                'checkin_pin' => Crypt::encryptString(Wedding::generatePin()),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn(['checkin_code', 'checked_in_at', 'checked_in_people']);
        });
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn(['checkin_key', 'checkin_pin']);
        });
    }
};
