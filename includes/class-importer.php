<?php
namespace WCDI;

class Importer {
    private $file_path;
    private $log = [];
    private $total = 0;
    private $updated = 0;
    private $errors = 0;

    public function __construct( $file_path ) {
        $this->file_path = $file_path;
    }

    public function run() {
        set_time_limit( 0 );

        $handle = fopen( $this->file_path, 'r' );
        if ( ! $handle ) {
            return [ 'error' => 'Не удалось открыть файл' ];
        }

        // Поддержка UTF-8 BOM
        $bom = fread( $handle, 3 );
        if ( $bom !== "\xEF\xBB\xBF" ) {
            rewind( $handle );
        }

        // Пропускаем заголовок
        fgetcsv( $handle, 0, ';' );

        while ( ( $row = fgetcsv( $handle, 0, ';' ) ) !== false ) {
            // Если строка "сломана" из-за переносов — собираем до конца кавычки
            $raw_line = '';
            while ( $row !== false && ( count( $row ) < 2 || ( count( $row ) > 1 && substr( $row[1], -1 ) !== '"' && strpos( $row[1], '"' ) !== false ) ) ) {
                $raw_line .= implode( ';', $row ) . "\n";
                $row = fgetcsv( $handle, 0, ';' );
            }
            if ( empty( $raw_line ) ) {
                $raw_line = implode( ';', $row );
            }

            // Разбиваем вручную по первому ;
            if ( strpos( $raw_line, ';' ) === false ) continue;
            list( $slug, $description ) = array_map( 'trim', explode( ';', $raw_line, 2 ) );

            // Убираем кавычки, если есть
            if ( $description[0] === '"' && substr( $description, -1 ) === '"' ) {
                $description = substr( $description, 1, -1 );
            }
            // Возвращаем переносы строк
            $description = str_replace( ['\n', '\r'], ["\n", "\r"], $description );

            if ( empty( $slug ) ) continue;

            $this->total++;

            $term = get_term_by( 'slug', $slug, 'product_cat' );
            if ( ! $term || is_wp_error( $term ) ) {
                $this->log( "Не найдена категория: <strong>$slug</strong>" );
                $this->errors++;
                continue;
            }

            $link = get_term_link( $term );
            $edit_link = get_edit_term_link( $term->term_id, 'product_cat' );

            $updated = $this->force_update_description( $term->term_id, $description );

            if ( $updated ) {
                $this->updated++;
                $this->log( "Обновлено: <a href=\"$link\" target=\"_blank\">{$term->name}</a> → <a href=\"$edit_link\" target=\"_blank\">[редактировать]</a>" );
            } else {
                $this->log( "Ошибка обновления: {$term->name}" );
                $this->errors++;
            }

            usleep( 30000 );
        }

        fclose( $handle );
        @unlink( $this->file_path );

        $this->log( "ГОТОВО! Обновлено: {$this->updated} из {$this->total}" );

        return [
            'success'  => true,
            'total'    => $this->total,
            'updated'  => $this->updated,
            'errors'   => $this->errors,
            'log'      => $this->log
        ];
    }

    private function force_update_description( $term_id, $description ) {
        global $wpdb;
        $result = $wpdb->update(
            $wpdb->term_taxonomy,
            [ 'description' => $description ],
            [ 'term_taxonomy_id' => $term_id ],
            [ '%s' ],
            [ '%d' ]
        );
        clean_term_cache( $term_id, 'product_cat' );
        return $result !== false;
    }

    private function log( $message ) {
        $this->log[] = current_time( 'H:i:s' ) . ' → ' . $message;
    }
}