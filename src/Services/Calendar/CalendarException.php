<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Services\Calendar;

use Sejongtf\Synology\Exceptions\FileOperationException;

class CalendarException extends FileOperationException
{
    /**
     * 두 덩어리로 이뤄진다.
     *
     * 400–421·599 는 Calendar API Guide 2.4 에서 왔다. FileStation 과 코드 집합은 같지만
     * 문구가 다르다. 두 문서가 각자 다르게 적어 뒀고 여기 것은 Calendar 가이드를 따른 것이라
     * 그대로 둔다. 패키지 바이너리와 UI 에서는 이 범위를 쓰는 흔적을 찾지 못했지만, 가이드가
     * 적어 둔 표이고 FileOperationException 상속도 여기에 걸려 있어 지우지 않는다.
     *
     * 9001–9023 은 Calendar 고유 코드다. 가이드에는 없고, Calendar 3.0.5 패키지의 UI 오류표
     * (`ui/syno-cal-err-code.json`)에서 왔다. 그 파일에는 문구 키만 있으므로 아래 문구는 키를
     * 풀어 쓴 것이다. 2.4.8 에는 9001–9014 만 있었고 9015 부터는 3.0 에서 더해졌다.
     *
     * @link  https://global.synologydownload.com/download/Document/Software/DeveloperGuide/Package/Calendar/2.4/enu/Synology_Calendar_API_Guide_enu.pdf
     */
    const ERROR_CODES = [
        400 => 'Invalid parameter of file operation',
        401 => 'Unknown error of file operation',
        402 => 'System is too busy',
        403 => 'This user does not have permission to execute this operation',
        404 => 'This group does not have permission to execute this operation',
        405 => 'This user/group does not have permission to execute this operation',
        406 => 'Cannot obtain user/group information from the account server',
        407 => 'Operation not permitted',
        408 => 'No such file or directory',
        409 => 'File system not supported',
        410 => 'Failed to connect internet-based file system (ex: CIFS)',
        411 => 'Read-only file system',
        412 => 'Filename too long in the non-encrypted file system',
        413 => 'Filename too long in the encrypted file system',
        414 => 'File already exists',
        415 => 'Disk quota exceeded',
        416 => 'No space left on device',
        417 => 'Input/output error',
        418 => 'Illegal name or path',
        419 => 'Illegal file name',
        420 => 'Illegal file name on FAT file system',
        421 => 'Device or resource busy',
        599 => 'No such task of the file operation',

        // Calendar 고유 코드. 줄 끝 주석은 UI 오류표의 원래 키다.
        9001 => 'Attachment quota exceeded',                                // exceed_attach_quota
        9002 => 'Event quota exceeded',                                     // exceed_event_quota
        9003 => 'Failed to copy to the sub-event',                          // copy_to_sub_event_failed
        9004 => 'A newer version of the event exists (dav_etag mismatch)',  // update_newer_version_event
        9005 => 'The event to update does not exist',                       // update_non_existent_event
        9006 => 'Database operation failed',                                // database_operation_failed
        9007 => 'No permission',                                            // no_permission
        9008 => 'Failed to connect to the Calendar daemon',                 // daemon_connnect_failed (원문 오탈자)
        9009 => 'Invalid parameter',                                        // invalid_parameter
        9010 => 'Failed to apply settings',                                 // apply_setting_failed
        9011 => 'Operation failed',                                         // default_fail_handler
        9012 => 'Failed to edit the event',                                 // edit_event_failed
        9013 => 'Socket connection failed',                                 // socket_connect_failed
        9014 => 'Invalid iCalendar (ICS) data',                             // invalid_ics_data
        9015 => 'Version mismatch',                                         // version_mismatch
        9016 => 'This API is deprecated',                                   // deprecate_api
        9017 => 'Calendar 3.0 data migration is in progress',               // calendar_3_updating
        9018 => 'The email address is duplicated',                          // email_is_duplicated
        9019 => 'Team contacts are being upgraded',                         // team_contact_upgrading
        9020 => 'Calendar 3.0 data migration failed',                       // calendar_3_update_failed
        9021 => 'Recurring event boundaries are being backfilled',          // repeated_event_boundary_backfilling
        9022 => 'Failed to backfill recurring event boundaries',            // repeated_event_boundary_backfill_failed
        9023 => 'API relay failed',                                         // api_relay_failed (Proxy 중계 실패)
    ];
}
