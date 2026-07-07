<?php
namespace local_ipacsi\enrollment;

defined('MOODLE_INTERNAL') || die();

/**
 * File API helpers for enrollment application documents.
 */
class document_service {
    public const COMPONENT = 'local_ipacsi';
    public const FILEAREA = 'applicationdocs';
    public const MAX_FILES = 10;
    public const MAX_BYTES = 10485760;

    /**
     * @return array
     */
    public static function file_options(): array {
        return [
            'subdirs' => 0,
            'maxbytes' => self::MAX_BYTES,
            'maxfiles' => self::MAX_FILES,
            'accepted_types' => ['.pdf', '.jpg', '.jpeg', '.png', '.doc', '.docx'],
        ];
    }

    /**
     * @return string[]
     */
    public static function allowed_extensions(): array {
        return ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
    }

    /**
     * Validate draft area contents. Returns error string or null if valid.
     *
     * @param int $draftitemid
     * @param bool $required
     */
    public static function validate_draft(int $draftitemid, bool $required): ?string {
        global $USER;

        if (!$draftitemid) {
            return $required ? get_string('application_error_documents_required', 'local_ipacsi') : null;
        }

        $info = file_get_draft_area_info($draftitemid);
        if ($required && (int) $info['filecount'] < 1) {
            return get_string('application_error_documents_required', 'local_ipacsi');
        }
        if ((int) $info['filecount'] > self::MAX_FILES) {
            return get_string('application_error_documents_maxfiles', 'local_ipacsi');
        }

        $fs = get_file_storage();
        $usercontext = \context_user::instance($USER->id);
        $files = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);
        $allowed = self::allowed_extensions();

        foreach ($files as $file) {
            if ($file->get_filesize() > self::MAX_BYTES) {
                return get_string('application_error_documents_maxsize', 'local_ipacsi');
            }
            $ext = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                return get_string('application_error_documents_type', 'local_ipacsi');
            }
        }

        return null;
    }

    /**
     * @param int $draftitemid
     * @param int $applicationid
     */
    public static function save_from_draft(int $draftitemid, int $applicationid): void {
        if (!$draftitemid) {
            return;
        }

        $context = \context_system::instance();
        file_save_draft_area_files(
            $draftitemid,
            $context->id,
            self::COMPONENT,
            self::FILEAREA,
            $applicationid,
            self::file_options()
        );
    }

    /**
     * @param int $applicationid
     * @return \stored_file[]
     */
    public static function get_files(int $applicationid): array {
        $fs = get_file_storage();
        $context = \context_system::instance();
        $files = $fs->get_area_files(
            $context->id,
            self::COMPONENT,
            self::FILEAREA,
            $applicationid,
            'filename',
            false
        );

        return array_values($files);
    }

    /**
     * @param \stored_file $file
     */
    public static function get_file_url(\stored_file $file): \moodle_url {
        return \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        );
    }
}
