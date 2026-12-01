<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\Property\Validator;

/**
 * The error keys apivalk's own validators report. The backing value is the `key` a client receives in a
 * validation error. Custom validators may report keys of their own as plain strings, see ValidatorResult.
 */
enum ValidationErrorEnum: string
{
    case FieldIsRequired = 'field_is_required';
    case FilterOperatorIsNotAllowed = 'filter_operator_is_not_allowed';
    case FilterRangeIsEmpty = 'filter_range_is_empty';
    case FilterSentTwice = 'filter_sent_twice';
    case FileIsLargerThanMaxSize = 'file_is_larger_than_max_size';
    case FileMediaTypeIsNotAllowed = 'file_media_type_is_not_allowed';
    case FileUploadFailed = 'file_upload_failed';
    case SortFieldIsNotAllowed = 'sort_field_is_not_allowed';
    case ValueDoesNotMatchPattern = 'value_does_not_match_pattern';
    case ValueIsHigherThanMaximum = 'value_is_higher_than_maximum';
    case ValueIsLongerThanMaxLength = 'value_is_longer_than_max_length';
    case ValueIsLowerThanMinimum = 'value_is_lower_than_minimum';
    case ValueIsNotAValidBase64String = 'value_is_not_a_valid_base64_string';
    case ValueIsNotAValidDate = 'value_is_not_a_valid_date';
    case ValueIsNotAValidDateTime = 'value_is_not_a_valid_date_time';
    case ValueIsNotAValidEnumValue = 'value_is_not_a_valid_enum_value';
    case ValueIsNotAnArray = 'value_is_not_an_array';
    case ValueIsNotAnObject = 'value_is_not_an_object';
    case ValueIsNotBoolean = 'value_is_not_boolean';
    case ValueIsNotNumeric = 'value_is_not_numeric';
    case ValueIsNotAString = 'value_is_not_a_string';
    case ValueIsShorterThanMinLength = 'value_is_shorter_than_min_length';

    /** The English message apivalk sends when no translator is configured. */
    public function message(): string
    {
        return match ($this) {
            self::FieldIsRequired => 'This field is required.',
            self::FilterOperatorIsNotAllowed => 'This filter operator is not allowed on this field.',
            self::FilterRangeIsEmpty => 'These filter conditions can never match at the same time.',
            self::FilterSentTwice => 'This filter was sent both in the request body and in the query string.',
            self::FileIsLargerThanMaxSize => 'This file is larger than the maximum allowed size.',
            self::FileMediaTypeIsNotAllowed => 'This file has a media type that is not allowed.',
            self::FileUploadFailed => 'This file could not be uploaded.',
            self::SortFieldIsNotAllowed => 'Sorting by this field is not allowed.',
            self::ValueDoesNotMatchPattern => 'This value does not match the required pattern.',
            self::ValueIsHigherThanMaximum => 'This value is higher than the maximum allowed value.',
            self::ValueIsLongerThanMaxLength => 'This value is longer than the maximum length.',
            self::ValueIsLowerThanMinimum => 'This value is lower than the minimum allowed value.',
            self::ValueIsNotAValidBase64String => 'This value is not a valid base64 string.',
            self::ValueIsNotAValidDate => 'This value is not a valid date.',
            self::ValueIsNotAValidDateTime => 'This value is not a valid date-time.',
            self::ValueIsNotAValidEnumValue => 'This value is not one of the allowed values.',
            self::ValueIsNotAnArray => 'This value is not an array.',
            self::ValueIsNotAnObject => 'This value is not an object.',
            self::ValueIsNotBoolean => 'This value is not a boolean.',
            self::ValueIsNotNumeric => 'This value is not numeric.',
            self::ValueIsNotAString => 'This value is not a string.',
            self::ValueIsShorterThanMinLength => 'This value is shorter than the minimum length.',
        };
    }
}
