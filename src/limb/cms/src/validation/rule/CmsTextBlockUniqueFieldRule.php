<?php

namespace limb\cms\src\validation\rule;

use limb\active_record\src\lmbActiveRecord;
use limb\validation\src\rule\lmbSingleFieldRule;
use limb\dbal\src\criteria\lmbSQLFieldCriteria;

class CmsTextBlockUniqueFieldRule extends lmbSingleFieldRule
{
    protected $model_class;
    protected $ignore;

    function __construct($field_name, $model_class, $ignore = null, $custom_error = null)
    {
        if (is_object($model_class)) { // for BC: model object passed as 2nd arg
            $this->ignore = $model_class;
            $this->model_class = get_class($model_class);
            $custom_error = $ignore;
        } else {
            $this->model_class = $model_class;
            $this->ignore = $ignore;
        }

        parent::__construct($field_name, $custom_error);
    }

    function check($value)
    {
        $criteria = new lmbSQLFieldCriteria($this->field_name, $value);
        if ($this->ignore)
            $criteria->addAnd(new lmbSQLFieldCriteria($this->ignore->getPrimaryKeyName(), $this->ignore->getId(), lmbSQLFieldCriteria::NOT_EQUAL));

        if (lmbActiveRecord::findFirst($this->model_class, $criteria))
            $this->error('Text block with field {Field} already exist');
    }
}
