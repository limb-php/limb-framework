<?php

namespace limb\cms\src\validation\rule;

use limb\validation\src\rule\lmbBaseValidationRule;
use limb\i18n\src\lmbI18n;
use limb\active_record\src\lmbActiveRecord;
use limb\dbal\src\criteria\lmbSQLCriteria;
use limb\dbal\src\criteria\lmbSQLFieldCriteria;
use limb\cms\src\model\lmbCmsNode;

class CmsTreeIdentifierRule extends lmbBaseValidationRule
{
    protected $field_name;
    protected $custom_error;
    protected $node_class;

    /**
     * @param string $field_name field holding the identifier
     * @param string $node_class node model class used to query siblings
     * @param string|null $custom_error
     */
    function __construct($field_name, $node_class = lmbCmsNode::class, $custom_error = null)
    {
        $this->field_name = $field_name;
        $this->node_class = $node_class;
        $this->custom_error = $custom_error;
    }

    /**
     * Datasource-based validation: reads identifier/parent_id/id from the
     * datasource array instead of depending on a model object, so it works
     * with BaseARValidator::validate($datasource).
     */
    protected function _doValidate($datasource)
    {
        $identifier = $datasource[$this->field_name] ?? null;

        if (!$this->check_identifier($identifier))
            return;

        $parent_id = $datasource['parent_id'] ?? null;
        $current_id = $datasource['id'] ?? null;

        $criteria = lmbSQLCriteria::equal($this->field_name, $identifier);
        $criteria->addAnd(lmbSQLCriteria::equal('parent_id', $parent_id));
        if ($current_id)
            $criteria->addAnd(new lmbSQLFieldCriteria('id', $current_id, lmbSQLFieldCriteria::NOT_EQUAL));

        if (lmbActiveRecord::findFirst($this->node_class, $criteria)) {
            $error = $this->custom_error ?? lmbI18n::translate('Duplicate tree identifier', 'cms');
            $this->error($error, array('Field' => $this->field_name));
        }
    }

    protected function check_identifier($value)
    {
        if (!preg_match('~^[a-zA-Z0-9-_\\.]+$~', $value)) {
            $error = $this->custom_error ?? lmbI18n::translate('{Field} can contain numeric, latin alphabet and `-`, `_`, `.` symbols only', 'cms');
            $this->error($error, array('Field' => $this->field_name));
            return false;
        }

        return true;
    }
}
