//<?php

/* To prevent PHP errors (extending class does not exist) revealing path */
if (! \defined('\IPS\SUITE_UNIQUE_KEY')) {
    exit;
}

abstract class awsses_hook_Email extends _HOOK_CLASS_
{
    public static function classToUse($type)
    {
        try {
            if (\IPS\Settings::i()->awsses_enabled) {
                return 'IPS\awsses\Outgoing\SES';
            }

            return parent::classToUse($type);
        } catch (\Error|\RuntimeException $e) {
            if (\defined('\IPS\DEBUG_HOOKS') and \IPS\DEBUG_HOOKS) {
                \IPS\Log::log($e, 'hook_exception');
            }

            if (method_exists(get_parent_class(), __FUNCTION__)) {
                return \call_user_func_array('parent::'.__FUNCTION__, \func_get_args());
            } else {
                throw $e;
            }
        }
    }
}
