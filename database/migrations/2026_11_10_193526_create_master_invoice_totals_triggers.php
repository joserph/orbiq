<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared("
            CREATE TRIGGER master_invoice_items_after_insert
            AFTER INSERT ON master_invoice_items
            FOR EACH ROW
            BEGIN
                UPDATE master_invoices
                SET
                    total_bunches = (
                        SELECT COALESCE(SUM(bunches), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total_fulls = (
                        SELECT COALESCE(SUM(fulls), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total_pieces = (
                        SELECT COALESCE(SUM(pieces), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total_stems = (
                        SELECT COALESCE(SUM(stems), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total = (
                        SELECT COALESCE(SUM(total), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    )
                WHERE id = NEW.master_invoice_id;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER master_invoice_items_after_update
            AFTER UPDATE ON master_invoice_items
            FOR EACH ROW
            BEGIN
                UPDATE master_invoices
                SET
                    total_bunches = (
                        SELECT COALESCE(SUM(bunches), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total_fulls = (
                        SELECT COALESCE(SUM(fulls), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total_pieces = (
                        SELECT COALESCE(SUM(pieces), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total_stems = (
                        SELECT COALESCE(SUM(stems), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    ),
                    total = (
                        SELECT COALESCE(SUM(total), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = NEW.master_invoice_id
                    )
                WHERE id = NEW.master_invoice_id;

                IF OLD.master_invoice_id <> NEW.master_invoice_id THEN
                    UPDATE master_invoices
                    SET
                        total_bunches = (
                            SELECT COALESCE(SUM(bunches), 0)
                            FROM master_invoice_items
                            WHERE master_invoice_id = OLD.master_invoice_id
                        ),
                        total_fulls = (
                            SELECT COALESCE(SUM(fulls), 0)
                            FROM master_invoice_items
                            WHERE master_invoice_id = OLD.master_invoice_id
                        ),
                        total_pieces = (
                            SELECT COALESCE(SUM(pieces), 0)
                            FROM master_invoice_items
                            WHERE master_invoice_id = OLD.master_invoice_id
                        ),
                        total_stems = (
                            SELECT COALESCE(SUM(stems), 0)
                            FROM master_invoice_items
                            WHERE master_invoice_id = OLD.master_invoice_id
                        ),
                        total = (
                            SELECT COALESCE(SUM(total), 0)
                            FROM master_invoice_items
                            WHERE master_invoice_id = OLD.master_invoice_id
                        )
                    WHERE id = OLD.master_invoice_id;
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER master_invoice_items_after_delete
            AFTER DELETE ON master_invoice_items
            FOR EACH ROW
            BEGIN
                UPDATE master_invoices
                SET
                    total_bunches = (
                        SELECT COALESCE(SUM(bunches), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = OLD.master_invoice_id
                    ),
                    total_fulls = (
                        SELECT COALESCE(SUM(fulls), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = OLD.master_invoice_id
                    ),
                    total_pieces = (
                        SELECT COALESCE(SUM(pieces), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = OLD.master_invoice_id
                    ),
                    total_stems = (
                        SELECT COALESCE(SUM(stems), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = OLD.master_invoice_id
                    ),
                    total = (
                        SELECT COALESCE(SUM(total), 0)
                        FROM master_invoice_items
                        WHERE master_invoice_id = OLD.master_invoice_id
                    )
                WHERE id = OLD.master_invoice_id;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS master_invoice_items_after_insert");
        DB::unprepared("DROP TRIGGER IF EXISTS master_invoice_items_after_update");
        DB::unprepared("DROP TRIGGER IF EXISTS master_invoice_items_after_delete");
    }
};
