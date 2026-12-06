<?php

namespace App\Controller\Admin;

use App\Entity\Bin;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class BinCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Bin::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        // POST /updateBin with a CSRF token (see templates/admin/update_bin_action.html.twig).
        $updateBin = Action::new('updateBin', 'Importer les bennes (open data)', 'fas fa-download')
            ->linkToRoute('updateBin')
            ->renderAsForm()
            ->setTemplatePath('admin/update_bin_action.html.twig')
            ->createAsGlobalAction();

        return $actions->add(Crud::PAGE_INDEX, $updateBin);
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
