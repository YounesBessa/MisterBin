<?php

namespace App\Controller\Admin;

use App\Entity\Bin;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class BinCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Bin::class;
    }

    public function configureFields(string $pageName): iterable
    {
        // Same fields as the EasyAdmin defaults, but lat/lon keep 8 decimals: with the default
        // number field (3 decimals) saving the edit form rounded the coordinates.
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('Name'),
            TextareaField::new('adress')->hideOnIndex(),
            NumberField::new('lat')->setNumDecimals(8),
            NumberField::new('lon')->setNumDecimals(8),
        ];
    }
}
